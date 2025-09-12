<?php

namespace Opencart\Admin\Model\Extension\Twoindexninja\Module;

/**
 * Model for 2Index.ninja Page Indexer Module
 * Handles installation and uninstallation logic.
 *
 * @author      2Index.ninja
 * @version     1.0.1
 * @license     GPL-2.0-only
 * @link        https://2index.ninja
 */
class TwoIndexNinja extends \Opencart\System\Engine\Model {

    /**
     * Installs the module.
     * Sets default settings, adds user permissions, and creates the admin menu event.
     */
    public function install(): void {
        // Load necessary core models
        $this->load->model('setting/setting');
        $this->load->model('user/user_group');
        $this->load->model('setting/event');

        // 1. Получаем существующие настройки (на случай, если они есть)
        $settings = $this->model_setting_setting->getSetting('module_two_index_ninja');

        // 2. Устанавливаем или перезаписываем значения по умолчанию
        $settings['module_two_index_ninja_status']   = 1;
        $settings['module_two_index_ninja_api_key']  = ''; // Устанавливаем пустой ключ при установке

        // 3. Сохраняем весь массив
        $this->model_setting_setting->editSetting('module_two_index_ninja', $settings);

        // 2. Add permissions for the main administrator group to access and modify the module
        // Note: For multi-user environments, you might want to handle permissions more granularly.
        $this->model_user_user_group->addPermission($this->user->getGroupId(), 'access', 'extension/twoindexninja/module/two_index_ninja');
        $this->model_user_user_group->addPermission($this->user->getGroupId(), 'modify', 'extension/twoindexninja/module/two_index_ninja');

        // 3. Add an event to inject the menu item into the admin sidebar
        $event_data = [
            'code'        => 'two_index_ninja_menu',
            'description' => '2Index.ninja Admin Menu',
            'trigger'     => 'admin/view/common/column_left/before',
            'action'      => 'extension/twoindexninja/module/two_index_ninja.menu',
            'status'      => 1, // Ensure the event is active
            'sort_order'  => 999
        ];
        $this->model_setting_event->addEvent($event_data);
    }

    /**
     * Uninstalls the module.
     * Removes settings, user permissions, and the admin menu event.
     */
    public function uninstall(): void {
        // Load necessary core models
        $this->load->model('setting/setting');
        $this->load->model('user/user_group');
        $this->load->model('setting/event');

        // 1. Delete all settings associated with this module
        $this->model_setting_setting->deleteSetting('module_two_index_ninja');

        // 2. Remove permissions (optional, but good practice)
        // Note: OpenCart doesn't have a built-in removePermission function,
        // this is typically handled by manually editing the user group.
        // For a clean uninstall, leaving permissions doesn't hurt, but for complex modules, you might write a custom query.

        // 3. Delete the event that adds the menu item
        $this->model_setting_event->deleteEventByCode('two_index_ninja_menu');
    }
}