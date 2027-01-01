<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * End-to-end seam: fake OData records in, our JSON API out. Runs the real `app:sync:all` against the
 * (emptied) test DB and calls the application over HTTP; only the Tweede Kamer API is faked.
 */
abstract class ApiTestCase extends WebTestCase
{
    use TruncatesTables;

    protected KernelBrowser $client;

    /** @var array<string, list<array<string, mixed>>> records per OData entity set */
    private array $records = [];

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // A reboot between requests would drop the fake OData client.
        $this->client->disableReboot();

        $this->records = [];
        static::getContainer()->set('goverment_odata_api.client', $this->fakeOdataClient());

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $this->truncateAllTables($em->getConnection());
    }

    /**
     * Runs the full sync with these records as the official record. Entity sets that are left out are empty.
     * The fake pages with $top and $skip, but does not apply $filter or $orderby.
     *
     * @param array<string, list<array<string, mixed>>> $records keyed by entity set, e.g. `Fractie`
     */
    protected function sync(array $records): void
    {
        $this->records = $records;

        \assert(static::$kernel !== null);
        $application = new Application(static::$kernel);
        $application->setAutoExit(false);

        $tester = new ApplicationTester($application);
        $tester->run(['command' => 'app:sync:all']);

        $tester->assertCommandIsSuccessful($tester->getDisplay());
    }

    /**
     * @return array<mixed>
     */
    protected function getJson(string $uri): array
    {
        $this->client->request('GET', $uri);

        self::assertResponseIsSuccessful();
        self::assertResponseFormatSame('json');

        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    private function fakeOdataClient(): MockHttpClient
    {
        return new MockHttpClient(
            function (string $method, string $url): MockResponse {
                $path = (string) parse_url($url, PHP_URL_PATH);
                parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

                $rows = array_slice(
                    $this->records[basename($path)] ?? [],
                    (int) ($query['$skip'] ?? 0),
                    isset($query['$top']) ? (int) $query['$top'] : null,
                );

                return new MockResponse(json_encode(['value' => $rows], JSON_THROW_ON_ERROR));
            },
            'https://odata.test/OData/v5/',
        );
    }
}
