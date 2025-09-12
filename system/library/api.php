<?php
namespace Opencart\System\Library\Extension\TwoIndexNinja;

class Api {
    private string $apiUrl = 'https://2index.ninja/api/v1/';
    private ?string $accessToken;

    public function __construct(string $accessToken = null) {
        $this->accessToken = $accessToken;
    }

    public function account(): array {
        return $this->makeRequest('account');
    }

    public function getWordpressProject(string $website): array {
        return $this->makeRequest('account/get_wordpress_project', ['website' => $website]);
    }

    public function registerUser(string $email, string $source = 'opencart_plugin'): array {
        return $this->makeRequest('register', ['email' => $email, 'source' => $source]);
    }

    public function getLinkSources(int $projectId): array {
        return $this->makeRequest('link_sources', ['project_id' => $projectId]);
    }

    public function addLinks(int $projectId, string $links, bool $google, bool $yandex, bool $bing): array {
        return $this->makeRequest('link/add', [
            'project_id' => $projectId,
            'links'      => $links,
            'google'     => $google ? 1 : 0,
            'yandex'     => $yandex ? 1 : 0,
            'bing'       => $bing ? 1 : 0
        ]);
    }

    public function addSitemap(int $projectId, string $sitemap, bool $google, bool $yandex, bool $bing, bool $watch): array {
        return $this->makeRequest('sitemap/add', [
            'project_id' => $projectId,
            'sitemap'    => $sitemap,
            'google'     => $google ? 1 : 0,
            'yandex'     => $yandex ? 1 : 0,
            'bing'       => $bing ? 1 : 0,
            'watch'      => $watch ? 1 : 0,
        ]);
    }

    public function clearQueue(int $projectId): array {
        return $this->makeRequest('project/' . $projectId . '/clear_queue', ['erase' => 1]);
    }

    public function updateSitemapWatch(int $projectId, int $sitemapId, bool $watch): array {
        return $this->makeRequest('sitemap/update_watch', [
            'project_id' => $projectId,
            'sitemap_id' => $sitemapId,
            'watch'      => $watch ? 1 : 0,
        ]);
    }

    public function deleteSitemap(int $projectId, int $sitemapId): array {
        return $this->makeRequest('sitemap/delete', [
            'project_id' => $projectId,
            'sitemap_id' => $sitemapId,
        ]);
    }

    private function makeRequest(string $endpoint, array $postData = []): array {
        $curl = curl_init();

        $headers = [
            'Accept: application/json'
        ];

        if ($this->accessToken) {
            $headers[] = 'Authorization: Bearer ' . $this->accessToken;
        }

        $options = [
            CURLOPT_URL            => $this->apiUrl . $endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
        ];

        if (!empty($postData)) {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = http_build_query($postData);
        }

        curl_setopt_array($curl, $options);
        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);

        if ($error) {
            return ['success' => false, 'message' => 'cURL Error: ' . $error];
        }

        $decoded = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return ['success' => false, 'message' => 'Invalid JSON response from API.'];
        }

        return $decoded;
    }
}