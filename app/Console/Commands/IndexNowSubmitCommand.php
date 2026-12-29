<?php

namespace App\Console\Commands;

use App\Services\Seo\StructuredData;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Tell IndexNow search engines which public pages changed. Operator-run, never
 * on boot: the protocol asks for changed pages only, and `--all` is for the
 * first submission or a change that touched every page.
 */
class IndexNowSubmitCommand extends Command
{
    /** The most URLs the protocol accepts in one request. */
    private const BATCH = 10_000;

    /**
     * @var string
     */
    protected $signature = 'indexnow:submit
        {urls?* : Added, changed or removed pages, as paths or absolute URLs}
        {--all : Submit every page in the live sitemap}';

    /**
     * @var string
     */
    protected $description = 'Notify IndexNow search engines (Bing, Yandex, ...) of changed public pages';

    public function handle(): int
    {
        $key = (string) config('services.indexnow.key');

        if (preg_match('/\A[A-Za-z0-9-]{8,128}\z/', $key) !== 1) {
            return $this->refuse('INDEXNOW_KEY is missing or is not 8-128 letters, digits and dashes.');
        }

        /** @var list<string> $given */
        $given = $this->argument('urls');

        if (($given === []) !== (bool) $this->option('all')) {
            return $this->refuse('Name the changed pages, or pass --all for the whole sitemap (not both).');
        }

        $keyLocation = StructuredData::url("{$key}.txt");

        try {
            $keyFile = Http::timeout(15)->get($keyLocation);

            if (! $keyFile->ok() || trim($keyFile->body()) !== $key) {
                return $this->refuse("{$keyLocation} does not serve the key. Deploy with INDEXNOW_KEY set first.");
            }

            $urls = $this->option('all') ? $this->sitemapUrls() : array_map($this->absolute(...), $given);
            $urls = array_values(array_unique($urls));

            if ($urls === []) {
                return $this->refuse('The sitemap lists no pages.');
            }

            foreach ($urls as $url) {
                if ($url !== StructuredData::url() && ! Str::startsWith($url, [StructuredData::url().'/', StructuredData::url().'?'])) {
                    return $this->refuse("{$url} is not on ".StructuredData::url().'.');
                }
            }

            foreach (array_chunk($urls, self::BATCH) as $batch) {
                $response = Http::timeout(30)->asJson()->post((string) config('services.indexnow.endpoint'), [
                    'host' => parse_url(StructuredData::url(), PHP_URL_HOST),
                    'key' => $key,
                    'keyLocation' => $keyLocation,
                    'urlList' => $batch,
                ])->throw();

                // 202: received, with the key still to be validated.
                $this->components->info('IndexNow answered '.$response->status().' for '.count($batch).' URLs.');
            }
        } catch (ConnectionException|RequestException $exception) {
            return $this->refuse($exception->getMessage());
        }

        return self::SUCCESS;
    }

    private function absolute(string $url): string
    {
        return Str::startsWith($url, ['http://', 'https://']) ? $url : StructuredData::url($url);
    }

    /**
     * The deployed sitemap, not one rendered here: it lists what a crawler
     * will find when it follows up.
     *
     * @return list<string>
     *
     * @throws ConnectionException|RequestException
     */
    private function sitemapUrls(): array
    {
        $xml = Http::timeout(30)->get(StructuredData::url('sitemap.xml'))->throw()->body();

        preg_match_all('~<loc>\s*(.*?)\s*</loc>~s', $xml, $matches);

        return array_map(fn (string $loc): string => html_entity_decode($loc, ENT_QUOTES | ENT_XML1), $matches[1]);
    }

    private function refuse(string $message): int
    {
        $this->components->error($message);

        return self::FAILURE;
    }
}
