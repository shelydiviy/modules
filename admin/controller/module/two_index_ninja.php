<?php
namespace Opencart\Admin\Controller\Extension\Twoindexninja\Module;

/**
 * Controller for 2Index.ninja Page Indexer Module
 *
 * @author      2Index.ninja
 * @version     1.0.1
 * @license     GPL-2.0-only
 * @link        https://2index.ninja
 */
class TwoIndexNinja extends \Opencart\System\Engine\Controller {
    private const EXTENSION_CODE = 'module_two_index_ninja';
    private const API_KEY_SETTING = 'module_two_index_ninja_api_key';
    private const EXTENSION_PATH = 'extension/twoindexninja/module/two_index_ninja';
    private array $error = [];

    /**
     * Main dashboard page.
     */
    public function index(): void {
        $this->load->language(self::EXTENSION_PATH);
        $this->document->setTitle($this->language->get('heading_title'));

        $data['breadcrumbs'] = $this->createBreadcrumbs();

        $data['link_indexing'] = $this->url->link(self::EXTENSION_PATH . '.indexing', 'user_token=' . $this->session->data['user_token']);
        $data['link_settings'] = $this->url->link(self::EXTENSION_PATH . '.settings', 'user_token=' . $this->session->data['user_token']);
        $data['link_faq'] = $this->url->link(self::EXTENSION_PATH . '.faq', 'user_token=' . $this->session->data['user_token']);

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view(self::EXTENSION_PATH . '_dashboard', $data));
    }

    /**
     * Settings page for API Key management.
     */
    public function settings(): void {
        $this->load->language(self::EXTENSION_PATH);
        $this->document->setTitle($this->language->get('heading_title'));
        $this->load->model('setting/setting');

        if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
            $action = $this->request->post['action'] ?? '';

            if ($action === 'add-api-key') {
                $apiKey = trim($this->request->post['api_key'] ?? '');
                if (!$this->validateApiKey($apiKey)) {
                    $this->error['warning'] = $this->language->get('error_api_key_invalid');
                } elseif (!$this->isApiKeyRegistered($apiKey)) {
                    $this->error['warning'] = $this->language->get('error_api_key_not_registered');
                } else {
                    $this->setApiKey($apiKey);
                    $this->session->data['success'] = $this->language->get('text_api_key_saved');
                    $this->response->redirect($this->url->link(self::EXTENSION_PATH . '.settings', 'user_token=' . $this->session->data['user_token'], true));
                }
            } elseif ($action === 'register-user') {
                $api = $this->getApi();
                $adminEmail = $this->config->get('config_email');
                $response = $api->registerUser($adminEmail);

                if ($this->isQuerySuccess($response) && isset($response['account']['api_key'])) {
                    $this->setApiKey($response['account']['api_key']);
                    $this->session->data['success'] = $this->language->get('text_register_success');
                } else {
                    $this->error['warning'] = $this->getQueryErrorMessage($response);
                }
                $this->response->redirect($this->url->link(self::EXTENSION_PATH . '.settings', 'user_token=' . $this->session->data['user_token'], true));
            }
        }

        $data['error_warning'] = $this->error['warning'] ?? '';
        if (isset($this->session->data['success'])) {
            $data['success'] = $this->session->data['success'];
            unset($this->session->data['success']);
        } else {
            $data['success'] = '';
        }

        $data['breadcrumbs'] = $this->createBreadcrumbs([['text' => $this->language->get('menu_settings')]]);

        $this->addScriptsAndStyles();

        $data['api_key'] = $this->getApiKey();
        $data['email'] = $this->language->get('text_not_specified');
        $data['plan'] = $this->language->get('text_not_selected');

        if ($data['api_key']) {
            $api = $this->getApi();
            $account = $api->account();
            if ($this->isQuerySuccess($account)) {
                $data['email'] = $account['account']['email'] ?? $data['email'];
                $data['plan'] = $account['account']['tariff'] ?? $data['plan'];
                if (empty($account['account']['email_verified'])) {
                    $data['error_warning'] = $this->language->get('error_email_not_verified');
                }
            } else {
                $data['error_warning'] = $this->getQueryErrorMessage($account);
            }
        }

        $data['save'] = $this->url->link(self::EXTENSION_PATH . '.settings', 'user_token=' . $this->session->data['user_token']);

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view(self::EXTENSION_PATH . '_settings', $data));
    }

    /**
     * Indexing dashboard page with project statistics.
     */
    public function indexing(): void {
        $this->load->language(self::EXTENSION_PATH);
        $this->document->setTitle($this->language->get('heading_title'));
        $this->addScriptsAndStyles();

        $apiKey = $this->getApiKey();
        if (!$apiKey) {
            $this->session->data['warning'] = $this->language->get('error_api_key_required');
            $this->response->redirect($this->url->link(self::EXTENSION_PATH . '.settings', 'user_token=' . $this->session->data['user_token']));
        }

        $data['breadcrumbs'] = $this->createBreadcrumbs([['text' => $this->language->get('menu_indexing')]]);

        $api = $this->getApi();
        $data['project'] = null;
        $data['sources'] = [];
        $data['account'] = null;

        $accountResponse = $api->account();
        if ($this->isQuerySuccess($accountResponse)) {
            $data['account'] = $accountResponse['account'];
        }

        $site_url = str_replace('admin/', '', \HTTP_SERVER);
        $projectResponse = $api->getWordpressProject($site_url);

        if ($this->isQuerySuccess($projectResponse)) {
            $data['project'] = $projectResponse['project'];
            $sourcesResponse = $api->getLinkSources($data['project']['id']);
            if (isset($sourcesResponse) && is_array($sourcesResponse)) {
                $data['sources'] = $sourcesResponse;
            }
        } else {
            $this->error['warning'] = $this->getQueryErrorMessage($projectResponse);
        }

        if (isset($this->session->data['warning'])) {
            $data['error_warning'] = $this->session->data['warning'];
            unset($this->session->data['warning']);
        } else {
            $data['error_warning'] = $this->error['warning'] ?? '';
        }

        $data['link_add_pages'] = $this->url->link(self::EXTENSION_PATH . '.addPages', 'user_token=' . $this->session->data['user_token']);
        $data['ajax_clear_queue'] = $this->url->link(self::EXTENSION_PATH . '.clearQueue', 'user_token=' . $this->session->data['user_token']);
        $data['ajax_toggle_watch'] = $this->url->link(self::EXTENSION_PATH . '.toggleWatchStatus', 'user_token=' . $this->session->data['user_token']);
        $data['ajax_delete_source'] = $this->url->link(self::EXTENSION_PATH . '.deleteSource', 'user_token=' . $this->session->data['user_token']);

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view(self::EXTENSION_PATH . '_indexing', $data));
    }

    /**
     * Page for adding URLs to be indexed.
     */
    public function addPages(): void {
        $this->load->language(self::EXTENSION_PATH);
        $this->document->setTitle($this->language->get('heading_title'));
        $this->addScriptsAndStyles();

        $apiKey = $this->getApiKey();
        if (!$apiKey) {
            $this->response->redirect($this->url->link(self::EXTENSION_PATH . '.settings', 'user_token=' . $this->session->data['user_token']));
        }

        if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
            $api = $this->getApi();

            // ИСПРАВЛЕНИЕ ЗДЕСЬ
            $site_url = str_replace('admin/', '', \HTTP_SERVER);
            $projectResponse = $api->getWordpressProject($site_url);
            // КОНЕЦ ИСПРАВЛЕНИЯ

            if (!$this->isQuerySuccess($projectResponse)) {
                $this->error['warning'] = $this->getQueryErrorMessage($projectResponse);
            } else {
                // ... остальной код метода остается без изменений
                $projectId = $projectResponse['project']['id'];
                $engines = $this->request->post['engine'] ?? [];
                $source = $this->request->post['source'] ?? '';

                if (empty($engines)) {
                    $this->error['warning'] = $this->language->get('error_engine_required');
                } elseif (empty($source)) {
                    $this->error['warning'] = $this->language->get('error_source_required');
                } else {
                    $setGoogle = in_array('google', $engines);
                    $setYandex = in_array('yandex', $engines);
                    $setBing = in_array('bing', $engines);
                    $response = null;

                    switch ($source) {
                        case 'sitemap':
                            $link = trim($this->request->post['sitemap_link'] ?? '');
                            if (empty($link) || !filter_var($link, FILTER_VALIDATE_URL)) {
                                $this->error['warning'] = $this->language->get('error_sitemap_invalid');
                            } else {
                                $watch = isset($this->request->post['submit_all_new_pages']);
                                $response = $api->addSitemap($projectId, $link, $setGoogle, $setYandex, $setBing, $watch);
                            }
                            break;
                        case 'list':
                            $linksList = $this->request->post['list_links'] ?? '';
                            $links = explode("\n", $linksList);
                            if (count($links) > 1000) {
                                $this->error['warning'] = $this->language->get('error_list_limit');
                            } else {
                                $links = array_filter($links, fn($link) => filter_var(trim($link), FILTER_VALIDATE_URL));
                                if (empty($links)) {
                                    $this->error['warning'] = $this->language->get('error_list_no_valid');
                                } else {
                                    $response = $api->addLinks($projectId, implode("\n", $links), $setGoogle, $setYandex, $setBing);
                                }
                            }
                            break;
                        case 'file':
                            if (!isset($this->request->files['file_input']) || $this->request->files['file_input']['error'] != UPLOAD_ERR_OK) {
                                $this->error['warning'] = $this->language->get('error_file_upload');
                            } else {
                                $file = $this->request->files['file_input'];
                                if ($file['size'] > 52428800) { // 50MB
                                    $this->error['warning'] = $this->language->get('error_file_size');
                                } elseif ($file['type'] != 'text/plain') {
                                    $this->error['warning'] = $this->language->get('error_file_type');
                                } else {
                                    $content = file_get_contents($file['tmp_name']);
                                    $links = explode("\n", $content);
                                    if (count($links) > 100000) {
                                        $this->error['warning'] = $this->language->get('error_file_limit');
                                    } else {
                                        $links = array_filter($links, fn($link) => filter_var(trim($link), FILTER_VALIDATE_URL));
                                        if (empty($links)) {
                                            $this->error['warning'] = $this->language->get('error_file_no_valid');
                                        } else {
                                            $response = $api->addLinks($projectId, implode("\n", $links), $setGoogle, $setYandex, $setBing);
                                        }
                                    }
                                }
                            }
                            break;
                    }

                    if ($response) {
                        if ($this->isQuerySuccess($response)) {
                            $this->session->data['success'] = $this->getQueryMessage($response);
                            $this->response->redirect($this->url->link(self::EXTENSION_PATH . '.indexing', 'user_token=' . $this->session->data['user_token']));
                        } else {
                            $this->error['warning'] = $this->getQueryErrorMessage($response);
                        }
                    }
                }
            }
        }

        $data['breadcrumbs'] = $this->createBreadcrumbs([
            ['text' => $this->language->get('menu_indexing'), 'href' => $this->url->link(self::EXTENSION_PATH . '.indexing', 'user_token=' . $this->session->data['user_token'])],
            ['text' => $this->language->get('text_add_pages')]
        ]);

        $data['error_warning'] = $this->error['warning'] ?? '';
        $data['action_url'] = $this->url->link(self::EXTENSION_PATH . '.addPages', 'user_token=' . $this->session->data['user_token']);

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view(self::EXTENSION_PATH . '_add_pages', $data));
    }

    /**
     * FAQ page.
     */
    public function faq(): void {
        $this->load->language(self::EXTENSION_PATH);
        $this->document->setTitle($this->language->get('heading_title'));

        $data['breadcrumbs'] = $this->createBreadcrumbs([['text' => $this->language->get('menu_faq')]]);

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view(self::EXTENSION_PATH . '_faq', $data));
    }

    /**
     * AJAX: Clear the processing queue.
     */
    public function clearQueue(): void {
        $this->load->language(self::EXTENSION_PATH);
        $json = [];

        if (!$this->user->hasPermission('modify', self::EXTENSION_PATH)) {
            $json['error'] = $this->language->get('error_permission');
        } else {
            $api = $this->getApi();

            // ИСПРАВЛЕНИЕ ЗДЕСЬ
            $site_url = str_replace('admin/', '', \HTTP_SERVER);
            $projectResponse = $api->getWordpressProject($site_url);
            // КОНЕЦ ИСПРАВЛЕНИЯ

            if (!$this->isQuerySuccess($projectResponse)) {
                $json['error'] = $this->getQueryErrorMessage($projectResponse);
            } else {
                $projectId = $projectResponse['project']['id'];
                $response = $api->clearQueue($projectId);
                if ($this->isQuerySuccess($response)) {
                    $json['success'] = $this->getQueryMessage($response);
                } else {
                    $json['error'] = $this->getQueryErrorMessage($response);
                }
            }
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    /**
     * AJAX: Toggle watch status for a sitemap.
     */
    public function toggleWatchStatus(): void {
        $this->load->language(self::EXTENSION_PATH);
        $json = [];

        if (!$this->user->hasPermission('modify', self::EXTENSION_PATH)) {
            $json['error'] = $this->language->get('error_permission');
        } elseif (!isset($this->request->post['id']) || !isset($this->request->post['watched'])) {
            $json['error'] = $this->language->get('error_missing_data');
        } else {
            $api = $this->getApi();

            // ИСПРАВЛЕНИЕ ЗДЕСЬ
            $site_url = str_replace('admin/', '', \HTTP_SERVER);
            $projectResponse = $api->getWordpressProject($site_url);
            // КОНЕЦ ИСПРАВЛЕНИЯ

            if (!$this->isQuerySuccess($projectResponse)) {
                $json['error'] = $this->getQueryErrorMessage($projectResponse);
            } else {
                $projectId = $projectResponse['project']['id'];
                $sourceId = (int)$this->request->post['id'];
                $newStatus = ($this->request->post['watched'] !== 'true');

                $response = $api->updateSitemapWatch($projectId, $sourceId, $newStatus);

                if ($this->isQuerySuccess($response)) {
                    $json['success'] = $this->language->get('text_watch_status_updated');
                } else {
                    $json['error'] = $this->getQueryErrorMessage($response);
                }
            }
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    /**
     * AJAX: Delete a link source.
     */
    public function deleteSource(): void {
        $this->load->language(self::EXTENSION_PATH);
        $json = [];

        if (!$this->user->hasPermission('modify', self::EXTENSION_PATH)) {
            $json['error'] = $this->language->get('error_permission');
        } elseif (!isset($this->request->post['id'])) {
            $json['error'] = $this->language->get('error_missing_data');
        } else {
            $api = $this->getApi();

            // ИСПРАВЛЕНИЕ ЗДЕСЬ
            $site_url = str_replace('admin/', '', \HTTP_SERVER);
            $projectResponse = $api->getWordpressProject($site_url);
            // КОНЕЦ ИСПРАВЛЕНИЯ

            if (!$this->isQuerySuccess($projectResponse)) {
                $json['error'] = $this->getQueryErrorMessage($projectResponse);
            } else {
                $projectId = $projectResponse['project']['id'];
                $sourceId = (int)$this->request->post['id'];

                $response = $api->deleteSitemap($projectId, $sourceId);

                if ($this->isQuerySuccess($response)) {
                    $json['success'] = $this->getQueryMessage($response);
                } else {
                    $json['error'] = $this->getQueryErrorMessage($response);
                }
            }
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    /**
     * Add menu item to the admin panel.
     */
    public function menu(string &$route, array &$data, mixed &$output): void {
        if ($this->user->hasPermission('access', self::EXTENSION_PATH)) {
            $this->load->language(self::EXTENSION_PATH);
            $links = [];
            $links[] = [
                'name'     => $this->language->get('menu_dashboard'),
                'href'     => $this->url->link(self::EXTENSION_PATH, 'user_token=' . $this->session->data['user_token']),
                'children' => []
            ];
            $links[] = [
                'name'     => $this->language->get('menu_indexing'),
                'href'     => $this->url->link(self::EXTENSION_PATH . '.indexing', 'user_token=' . $this->session->data['user_token']),
                'children' => []
            ];
            $links[] = [
                'name'     => $this->language->get('menu_settings'),
                'href'     => $this->url->link(self::EXTENSION_PATH . '.settings', 'user_token=' . $this->session->data['user_token']),
                'children' => []
            ];
            $links[] = [
                'name'     => $this->language->get('menu_faq'),
                'href'     => $this->url->link(self::EXTENSION_PATH . '.faq', 'user_token=' . $this->session->data['user_token']),
                'children' => []
            ];

            $data['menus'][] = [
                'id'       => 'menu-2index-ninja',
                'icon'     => 'fa-solid fa-search-plus',
                'name'     => $this->language->get('menu_main'),
                'href'     => '',
                'children' => $links
            ];
        }
    }

    /**
     * Installation routine for the module.
     */
    public function install(): void {
        $this->load->model(self::EXTENSION_PATH);
        $this->model_extension_twoindexninja_module_two_index_ninja->install();
    }

    /**
     * Uninstallation routine for the module.
     */
    public function uninstall(): void {
        $this->load->model(self::EXTENSION_PATH);
        $this->model_extension_twoindexninja_module_two_index_ninja->uninstall();
    }

    // --- Private Helper Methods ---

    private function getApi($apiKey = null) {
        $this->load->library('extension/twoindexninja/api');

        if ($apiKey === null) {
            $apiKey = $this->getApiKey();
        }
        return new \Opencart\System\Library\Extension\TwoIndexNinja\Api($apiKey);
    }

    private function createBreadcrumbs(array $additional = []): array {
        $breadcrumbs = [];
        $breadcrumbs[] = [
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
        ];
        $breadcrumbs[] = [
            'text' => $this->language->get('heading_title'),
            'href' => $this->url->link(self::EXTENSION_PATH, 'user_token=' . $this->session->data['user_token'])
        ];

        foreach ($additional as $crumb) {
            $breadcrumbs[] = [
                'text' => $crumb['text'],
                'href' => $crumb['href'] ?? ''
            ];
        }

        return $breadcrumbs;
    }

    private function addScriptsAndStyles(): void {
        $this->document->addStyle('/extension/twoindexninja/admin/view/javascript/toastify/toastify.min.css');
        $this->document->addStyle('/extension/twoindexninja/admin/view/stylesheet/two_index_ninja.css');
        $this->document->addScript('/extension/twoindexninja/admin/view/javascript/toastify/toastify.min.js');
        $this->document->addScript('/extension/twoindexninja/admin/view/javascript/two_index_ninja.js');
    }

    private function validate(): bool {
        if (!$this->user->hasPermission('modify', self::EXTENSION_PATH)) {
            $this->error['warning'] = $this->language->get('error_permission');
        }
        return !$this->error;
    }

    private function getApiKey(): string {
        return (string)$this->config->get(self::API_KEY_SETTING);
    }

    private function setApiKey(string $apiKey): void {
        $this->load->model('setting/setting');

        // 1. Получаем все существующие настройки для нашей группы
        $settings = $this->model_setting_setting->getSetting(self::EXTENSION_CODE);

        // 2. Обновляем или добавляем значение API ключа в массив
        $settings[self::API_KEY_SETTING] = $apiKey;

        // 3. Сохраняем ВЕСЬ массив настроек обратно
        $this->model_setting_setting->editSetting(self::EXTENSION_CODE, $settings);
    }

    private function isApiKeyRegistered(string $apiKey): bool {
        $api = $this->getApi($apiKey);
        $response = $api->account();
        return $this->isQuerySuccess($response);
    }

    private function validateApiKey(string $apiKey): bool {
        return preg_match('/^[a-zA-Z0-9!@#$%^&*()_+-=|]{15,}$/', $apiKey);
    }

    private function isQuerySuccess($response): bool {
        return isset($response['success']) && $response['success'] == 1;
    }

    private function getQueryMessage($response): string {
        return isset($response['message']) ? (string)$response['message'] : $this->language->get('error_unknown');
    }

    private function getQueryErrorMessage($response): string {
        if (!is_array($response)) {
            return $this->language->get('error_unknown');
        }
        if (isset($response['message'])) {
            return (string)$response['message'];
        }
        if (isset($response['errors']) && is_array($response['errors'])) {
            $firstError = reset($response['errors']);
            return is_array($firstError) ? (string)reset($firstError) : (string)$firstError;
        }
        return $this->language->get('error_unknown');
    }
}