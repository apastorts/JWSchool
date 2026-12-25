<?php

namespace App\Workbook;

use Carbon\Carbon;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Reads the weekly meetings out of a workbook EPUB.
 *
 * It relies on the structure of the pages and never on their wording, so it
 * works the same in every language. That structure (numbered assignments) has
 * been in use since January 2024; older workbooks are not supported.
 */
class WorkbookParser
{
    /** The three sections of a meeting, in the order they are printed. */
    const SECTIONS = ['treasures', 'teachers', 'living'];

    /** Size of the talks.title column. */
    const TITLE_LENGTH = 255;

    /**
     * @param  string  $path  Path of the EPUB
     * @param  Carbon  $issue  First month of the workbook
     * @return array  Meetings keyed by the Monday of their week (Y-m-d)
     */
    public function parse($path, Carbon $issue)
    {
        $meetings = [];
        $monday = $this->firstMonday($issue);

        foreach ($this->pages($path) as $html) {
            $page = $this->load($html);

            // Skips the cover, the Memorial reading schedule and other articles.
            if (!$this->assignments($page)) {
                continue;
            }

            $monday = $this->findMonday($page, $monday, $issue);
            $meetings[$monday->toDateString()] = $this->meeting($page);
            $monday = $monday->copy()->addWeek();
        }

        if (!$meetings) {
            throw new WorkbookException(
                'No meetings found in the '.$issue->format('Y-m').' workbook. Only workbooks from January 2024 on are supported.'
            );
        }

        return $meetings;
    }

    private function pages($path)
    {
        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            throw new WorkbookException('The downloaded workbook is not a valid EPUB file.');
        }

        $pages = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);

            // Articles are named after their document id, like 202026401.xhtml.
            if (preg_match('~(?:^|/)(\d+)\.xhtml$~', $name, $match)) {
                $pages[(int) $match[1]] = $zip->getFromIndex($i);
            }
        }

        $zip->close();
        ksort($pages);

        return $pages;
    }

    private function load($html)
    {
        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);

        // The XML declaration makes libxml read the page as UTF-8.
        $html = preg_replace('/^\s*<\?xml.*?\?>/s', '', $html);
        $document->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NONET);

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    private function firstMonday(Carbon $issue)
    {
        $monday = $issue->copy()->startOfMonth();

        while ($monday->dayOfWeek !== Carbon::MONDAY) {
            $monday->addDay();
        }

        return $monday;
    }

    /**
     * The first number in the heading ("NOVEMBER 2-8", "2-8 DE NOVIEMBRE") is
     * the day the week starts. Weeks come in order, but some can be missing
     * because there is no midweek meeting, like the week of the Memorial.
     */
    private function findMonday(DOMXPath $page, Carbon $from, Carbon $issue)
    {
        $heading = $this->text($page->query('//h1')->item(0));
        $end = $issue->copy()->startOfMonth()->addMonths(2);

        if (preg_match('/\d+/', $heading, $match)) {
            for ($monday = $from->copy(); $monday->lt($end); $monday->addWeek()) {
                if ($monday->day === (int) $match[0]) {
                    return $monday;
                }
            }
        }

        throw new WorkbookException("Could not work out the date of the week \"$heading\".");
    }

    private function meeting(DOMXPath $page)
    {
        $titles = $page->query('//h2[not(ancestor::header)]');

        if ($titles->length !== count(self::SECTIONS)) {
            throw new WorkbookException('The workbook has changed its format and cannot be read.');
        }

        $meeting = [];

        foreach (self::SECTIONS as $i => $section) {
            $meeting[$section] = ['title' => ['Title', $this->text($titles->item($i))]];
        }

        foreach ($this->assignments($page) as $heading) {
            $position = (int) $page->evaluate('count(preceding::h2[not(ancestor::header)])', $heading);

            if ($position === 0) {
                throw new WorkbookException('The workbook has changed its format and cannot be read.');
            }

            $title = $this->text($heading);
            $number = (int) $title;
            $detail = $this->text($page->query('following::p[1]', $heading)->item(0));

            // The first paragraph starts with the length: "(3 min.) HOUSE TO HOUSE..."
            if (preg_match('/^\(\d+/', $detail)) {
                $title .= ' '.$detail;
            }

            $meeting[self::SECTIONS[$position - 1]]['part'.$number] = [
                'Part '.$number,
                Str::limit($title, self::TITLE_LENGTH - 3),
            ];
        }

        return $meeting;
    }

    /**
     * Assignments are numbered ("4. Starting a Conversation"); songs, prayers
     * and comments are not.
     */
    private function assignments(DOMXPath $page)
    {
        $assignments = [];

        foreach ($page->query('//h3') as $heading) {
            if (preg_match('/^\d+\.\s/', $this->text($heading))) {
                $assignments[] = $heading;
            }
        }

        return $assignments;
    }

    private function text($node)
    {
        if (!$node) {
            return '';
        }

        // Also drops the invisible characters jw.org uses to control line breaks.
        $text = preg_replace('/[\x{200B}\x{2060}\x{FEFF}]/u', '', $node->textContent);

        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
    }
}
