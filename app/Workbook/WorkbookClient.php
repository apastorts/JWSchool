<?php

namespace App\Workbook;

use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Arr;

/**
 * Downloads the Life and Ministry Meeting Workbook (EPUB) published on jw.org.
 */
class WorkbookClient
{
    const LINKS_URL = 'https://b.jw-cdn.org/apis/pub-media/GETPUBMEDIALINKS';

    /** App language => jw.org language code. */
    const LANGUAGES = [
        'en' => 'E',
        'es' => 'S',
    ];

    private $http;

    public function __construct(Client $http)
    {
        $this->http = $http;
    }

    /**
     * Each workbook covers two months and is named after the first one, which
     * is always odd: 202611 has every week that starts in November or December.
     */
    public static function issueMonth(Carbon $monday)
    {
        $month = $monday->copy()->startOfMonth();

        return $month->month % 2 === 0 ? $month->subMonth() : $month;
    }

    /**
     * Downloads a workbook into a temporary file, which the caller must delete.
     *
     * @param  Carbon  $issue  First month of the workbook
     * @param  string  $language  Key of LANGUAGES
     * @return string  Path of the EPUB
     */
    public function download(Carbon $issue, $language)
    {
        $url = $this->epubUrl($issue, self::LANGUAGES[$language]);
        $path = tempnam(sys_get_temp_dir(), 'mwb');

        try {
            $this->http->request('GET', $url, ['sink' => $path, 'timeout' => 120]);
        } catch (GuzzleException $e) {
            @unlink($path);

            throw new WorkbookException('Could not download the workbook: '.$e->getMessage(), 0, $e);
        }

        return $path;
    }

    private function epubUrl(Carbon $issue, $code)
    {
        $unavailable = 'The '.$issue->format('Y-m').' workbook is not available on jw.org in this language.';

        try {
            $response = $this->http->request('GET', self::LINKS_URL, [
                'timeout' => 30,
                'query' => [
                    'output' => 'json',
                    'pub' => 'mwb',
                    'issue' => $issue->format('Ym'),
                    'fileformat' => 'EPUB',
                    'alllangs' => 0,
                    'langwritten' => $code,
                ],
            ]);
        } catch (ClientException $e) {
            if ($e->getResponse()->getStatusCode() === 404) {
                throw new WorkbookException($unavailable, 0, $e);
            }

            throw new WorkbookException('Could not reach jw.org: '.$e->getMessage(), 0, $e);
        } catch (GuzzleException $e) {
            throw new WorkbookException('Could not reach jw.org: '.$e->getMessage(), 0, $e);
        }

        $url = Arr::get(json_decode((string) $response->getBody(), true), "files.$code.EPUB.0.file.url");

        if (!$url) {
            throw new WorkbookException($unavailable);
        }

        return $url;
    }
}
