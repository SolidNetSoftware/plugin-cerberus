<?php

class CerberusPlugin extends Plugin
{
    private $cerberusSyncTable          = 'cerberus_sync';
    private $cerberusConfigTable        = 'cerberus_configuration';
    private $cerberusMappingTable       = 'cerberus_mapping';
    private $cerberusDepartmentsTable   = 'cerberus_departments';

    public function __construct()
    {
        $this->loadConfig(dirname(__FILE__) . DS . 'config.json');
        Configure::load('cerberus', dirname(__FILE__) . DS . 'config' . DS);

        Language::loadLang('cerberus', null, dirname(__FILE__) . DS . 'language' . DS);

        Loader::loadComponents($this, ['Input', 'Record']);
        Loader::loadModels($this, ['AppModels.Clients', 'CronTasks']);
        Loader::load(dirname(__FILE__) . DS . 'cron' . DS . 'sync.php');
    }

    public function install($plugin_id)
    {
        if (!isset($this->Record)) {
            Loader::loadComponents($this, ['Record']);
        }

        // cerberus config
        $this->Record
            // primary key
            ->setField('id', ['type' => 'int','size' => 10,'unsigned' => true,'auto_increment' => true])
            // fields
            ->setField('cerberus_secret_key', ['type' => 'varchar', 'size' => 60])
            ->setField('cerberus_shared_secret', ['type' => 'varchar', 'size' => 60])
            ->setField('cerberus_url', ['type' => 'varchar', 'size' => 60])
            ->setField('sort_descending', ['type' => 'int','size' => 1, 'is_null' => true])
            ->setField('attachments_allowed', ['type' => 'int','size' => 1, 'is_null' => true])
            ->setField('public_human_verification', ['type' => 'int', 'size' => 1, 'default' => 1])
            ->setField('public_guest_attachments', ['type' => 'int', 'size' => 1, 'default' => 0])
            ->setField('recipients_allowed', ['type' => 'int', 'size' => 1, 'default' => 0])
            ->setField('public_guest_recipients', ['type' => 'int', 'size' => 1, 'default' => 0])
            ->setField('blesta_company_id', ['type' => 'int','size' => 10, 'unsigned' => true, 'is_null' => false, 'auto_increment' => false])
            ->setKey(['id'], 'primary')
            ->setKey(['blesta_company_id'], 'unique')
            ->create($this->cerberusConfigTable, true);

        // departments
        $this->Record
            // primary key
            ->setField('id', ['type' => 'int','size' => 10,'unsigned' => true,'auto_increment' => true])
            // fields
            ->setField('name', ['type' => 'varchar', 'size' => 60])
            ->setField('description', ['type' => 'text'])
            ->setField('group', ['type' => 'varchar', 'size' => 60])
            ->setField('bucket', ['type' => 'varchar', 'size' => 60])
            ->setField('custom_fields', ['type' => 'text'])
            ->setField('access', ['type' => 'enum', 'size' => "'standard','routed','view_only','public'", 'default' => 'standard'])
            ->setField('blesta_company_id', ['type' => 'int','size' => 10, 'unsigned' => true, 'is_null' => false, 'auto_increment' => false])
            ->setKey(['id'], 'primary')
            ->setKey(['blesta_company_id'], 'index')
            ->create($this->cerberusDepartmentsTable, true);

        // mapping between users and cerb org
        $this->Record
            // primary key
            ->setField('id', ['type' => 'int','size' => 10, 'unsigned' => true, 'is_null' => false, 'auto_increment' => false])
            // fields
            ->setField('cerb_org_id', ['type' => 'int','size' => 10, 'unsigned' => true, 'is_null' => false, 'auto_increment' => false])
            ->setField('blesta_company_id', ['type' => 'int','size' => 10, 'unsigned' => true, 'is_null' => false, 'auto_increment' => false])
            ->setKey(['id'], 'primary')
            ->setKey(['cerb_org_id'], 'unique')
            ->setKey(['blesta_company_id'], 'index')
            ->create($this->cerberusMappingTable, true);

        // one-time user sync
        $this->Record
            // primary key
            ->setField('id', ['type' => 'int','size' => 10, 'unsigned' => true, 'is_null' => false, 'auto_increment' => true])
            // fields
            ->setField('blesta_company_id', ['type' => 'int', 'size' => 10, 'unsigned' => true, 'is_null' => false, 'auto_increment' => false])
            ->setField('date_created', ['type' => 'datetime'])
            ->setField('date_updated', ['type' => 'datetime'])
            ->setField('status', ['type' => 'enum', 'size' => "'pending', 'in_progress', 'completed', 'completed-errors'", 'default' => 'pending'])
            ->setField('total', ['type' => 'int', 'size' => 10, 'unsigned' => true, 'is_null' => false, 'auto_increment' => false])
            ->setField('completed', ['type' => 'int', 'size' => 10, 'unsigned' => true, 'is_null' => false, 'auto_increment' => false, 'default' => 0])
            ->setField('query', ['type' => 'mediumtext'])
            ->setField('errors', ['type' => 'mediumtext', 'is_null' => true])
            ->setKey(['id'], 'primary')
            ->setKey(['blesta_company_id'], 'index')
            ->create($this->cerberusSyncTable, true);

        $this->installCron();
    }

    public function uninstall($plugin_id, $last_instance)
    {
        foreach ([$this->cerberusConfigTable, $this->cerberusDepartmentsTable, $this->cerberusMappingTable, $this->cerberusSyncTable] as $i) {
            $this->Record->from($i)->where('blesta_company_id', '=', Configure::get('Blesta.company_id'))->delete();
            if ($this->Record->from($i)->select()->numResults() == 0) {
                $this->Record->drop($i, true);
            }
        }

        $this->deleteCronTask('cerberus_user_sync', $last_instance);
    }

    public function upgrade($current_version, $plugin_id)
    {
        // Ensure new version is greater than installed version
        if (version_compare($this->getVersion(), $current_version) < 0) {
            $this->Input->setErrors([
                'version' => [
                    'invalid' => 'Downgrades are not allowed.'
                ]
            ]);
            return;
        }

        if (version_compare($current_version, '2.0.0', '<')) {
            $this->updateSchema();
            $this->resetNav();
        }
    }

    /**
     * Brings the tables to the current schema. Each change is skipped when it is already applied, so the upgrade
     * also works on installs that were changed by an earlier run of an unreleased version.
     */
    private function updateSchema()
    {
        $accessType = "'standard','routed','view_only','public'";
        $column = $this->getColumnType($this->cerberusDepartmentsTable, 'access');

        if ($column === null) {
            $this->Record
                ->setField('access', ['type' => 'enum', 'size' => $accessType, 'default' => 'standard'])
                ->alter($this->cerberusDepartmentsTable);
        } elseif (strpos($column, "'public'") === false) {
            // Record can only add or drop columns, so the column is rebuilt and the existing values are restored
            $rows = $this->Record->select(['id', 'access'])->from($this->cerberusDepartmentsTable)->fetchAll();

            $this->Record->setField('access', null, false)->alter($this->cerberusDepartmentsTable);
            $this->Record
                ->setField('access', ['type' => 'enum', 'size' => $accessType, 'default' => 'standard'])
                ->alter($this->cerberusDepartmentsTable);

            foreach ($rows as $row) {
                $this->Record->where('id', '=', $row->id)->update($this->cerberusDepartmentsTable, ['access' => $row->access]);
            }
        }

        $settings = [
            'public_human_verification' => 1,
            'public_guest_attachments' => 0,
            'recipients_allowed' => 0,
            'public_guest_recipients' => 0
        ];
        foreach ($settings as $field => $default) {
            if ($this->getColumnType($this->cerberusConfigTable, $field) === null) {
                $this->Record
                    ->setField($field, ['type' => 'int', 'size' => 1, 'default' => $default])
                    ->alter($this->cerberusConfigTable);
            }
        }
    }

    /**
     * @return string|null The column type (e.g. "enum('a','b')"), or null when the column does not exist
     */
    private function getColumnType($table, $column)
    {
        $row = $this->Record->select('COLUMN_TYPE')
            ->from('information_schema.COLUMNS')
            ->where('TABLE_SCHEMA', '=', Configure::get('Blesta.database_info')['database'])
            ->where('TABLE_NAME', '=', $table)
            ->where('COLUMN_NAME', '=', $column)
            ->fetch();

        return $row ? (array_change_key_case((array) $row)['column_type'] ?? null) : null;
    }

    /**
     * Removes the staff and client navigation actions so Blesta registers them from getActions() as new items on
     * this upgrade. Blesta otherwise re-attaches each kept navigation row to its previous parent URL, which leaves
     * the child items at the top level whenever the parent URL has changed between versions.
     */
    private function resetNav()
    {
        $actions = $this->Record->select('actions.id')
            ->from('actions')
            ->innerJoin('plugins', 'plugins.id', '=', 'actions.plugin_id', false)
            ->where('plugins.dir', '=', 'cerberus')
            ->where('actions.location', 'in', ['nav_staff', 'nav_client', 'nav_public'])
            ->fetchAll();

        foreach ($actions as $action) {
            $this->Record->from('navigation_items')->where('action_id', '=', $action->id)->delete();
            $this->Record->from('actions')->where('id', '=', $action->id)->delete();
        }
    }

    /**
     * Removes the given cron task
     *
     * @param string $task The cron task key to remove
     * @param bool $last_instance Whether the plugin is being completely uninstalled
     */
    private function deleteCronTask($task, $last_instance = false)
    {
        // Delete the cron task run
        if (($task_run = $this->CronTasks->getTaskRunByKey($task, 'cerberus'))) {
            $this->CronTasks->deleteTaskRun($task_run->task_run_id);
        }

        // Delete the cron task only if this is the last instance
        if (
            $last_instance &&
            ($cron_task = $this->CronTasks->getByKey($task, 'cerberus'))
        ) {
            $this->CronTasks->deleteTask($cron_task->id, 'plugin', 'cerberus');
        }
    }

    public function installCron()
    {
        $cronTask =
            [
                'key' => 'cerberus_user_sync',
                'task_type' => 'plugin',
                'dir' => 'cerberus',
                'name' => Language::_('cerberus.cron.name', true),
                'description' => Language::_('cerberus.cron.desc', true),
                'type' => 'interval',
                'type_value' => 1,
                'enabled' => 1
            ];

        // Delete any current cron tasks
        if (($cron = $this->CronTasks->getByKey($cronTask['key'], $cronTask['dir'], $cronTask['task_type']))) {
            $this->CronTasks->deleteTask($cron->id, $cronTask['task_type'], $cronTask['dir']);
        }

        // Create the cron task
        $cron = $this->CronTasks->add($cronTask);

        if (($errors = $this->CronTasks->errors())) {
            $this->Input->setErrors($errors);
            return false;
        }

        // Create the cron task run
        $task_vars = [
            'enabled' => $cronTask['enabled'],
            $cronTask['type'] => $cronTask['type_value']
        ];

        $this->CronTasks->addTaskRun($cron, $task_vars);

        if (($errors = $this->CronTasks->errors())) {
            $this->Input->setErrors($errors);
            return false;
        }

        return true;
    }

    public function cron($key): array
    {
        if ($key != 'cerberus_user_sync') {
            return [];
        }

        $sync = new Sync();
        return $sync->runSyncJob();
    }


    public function getPermissionGroups()
    {
        return [
            [
                'name' => Language::_('CerberusPlugin.name', true),
                'level' => 'staff',
                'alias' => 'cerberus.permission.staff'
            ]//,
            //[
            //    'name' => Language::_('cerberus.client.navbar.title', true),
            //    'level' => 'client',
            //    'alias' => 'cerberus.permission.client'
            //]
        ];
    }

    public function getPermissions()
    {
        return [

            // Admin Area
            [
                'group_alias' => 'cerberus.permission.staff',
                'name' => Language::_('cerberus.admin.navbar.config', true),
                'alias' => 'cerberus.admin_config',
                'action' => '*'
            ],
            [
                'group_alias' => 'cerberus.permission.staff',
                'name' => Language::_('cerberus.admin.navbar.departments', true),
                'alias' => 'cerberus.admin_departments',
                'action' => '*'
            ],
            [
                'group_alias' => 'cerberus.permission.staff',
                'name' => Language::_('cerberus.admin.navbar.sync', true),
                'alias' => 'cerberus.admin_sync',
                'action' => '*'
            ]//,

            // Client Area
            //[
            //    'group_alias' => 'cerberus.permission.client',
            //    'name' => Language::_('cerberus.client.navbar.title', true),
            //    'alias' => 'cerberus.tickets',
            //    'action' => '*'
            //]
        ];
    }


    public function getActions()
    {
        return [
            // client area
            [
                'action' => 'nav_primary_client',
                'uri' => 'plugin/cerberus/tickets/',
                'name' => Language::_('cerberus.client.navbar.title', true),
                'options' => [
                    'sub' => [
                        [
                            'uri' => 'plugin/cerberus/tickets/index/',
                            'name' => Language::_('cerberus.client.navbar.tickets', true)
                        ],
                        [
                            'uri' => 'plugin/cerberus/tickets/open/',
                            'name' => Language::_('cerberus.client.navbar.open', true)
                        ]
                    ]
                ]
            ],
            [
                'action' => 'widget_client_home',
                'uri' => 'plugin/cerberus/tickets/dashboard/',
                'name' => Language::_('cerberus.client.widget.title', true)
            ],
            // admin area
            [
                'location' => 'nav_staff',
                'url' => 'plugin/cerberus/admin_config/',
                'name' => Language::_('cerberus.admin.navbar.title', true),
                'icon' => 'bi-headset',
                'options' => [
                    'sub' => [
                        [
                            'url' => 'plugin/cerberus/admin_config/index/',
                            'name' => Language::_('cerberus.admin.navbar.config', true)
                        ],
                        [
                            'url' => 'plugin/cerberus/admin_departments/',
                            'name' => Language::_('cerberus.admin.navbar.departments', true)
                        ],
                        [
                            'url' => 'plugin/cerberus/admin_sync/',
                            'name' => Language::_('cerberus.admin.navbar.sync', true)
                        ]
                    ]
                ]
            ]
        ];
    }

    public function getEvents()
    {
        return [
            [
               'event' => 'Clients.create',
               'callback' => ['this', 'clientEvents']
            ],
            [
               'event' => 'Clients.edit',
               'callback' => ['this', 'clientEvents']
            ],
            [
               'event' => 'Clients.delete',
               'callback' => ['this', 'clientEvents']
            ],
            [
               'event' => 'Contacts.add',
               'callback' => ['this', 'contactEvents']
            ],
            [
               'event' => 'Contacts.edit',
               'callback' => ['this', 'contactEvents']
            ],
            [
               'event' => 'Contacts.delete',
               'callback' => ['this', 'contactEvents']
            ]
        ];
    }

    public function clientEvents($event)
    {
        // For now do nothing
        return;
    }

    public function contactEvents($event)
    {
        $sync = new Sync();
        $sync->callBackEvent($event);
    }

    /**
     * Returns all cards to be configured for this plugin (invoked after install() or upgrade(),
     * overwrites all existing cards)
     *
     * @return array A numerically indexed array containing:
     *
     *  - level The level this card should be displayed on (client or staff) (optional, default client)
     *  - callback A method defined by the plugin class for calculating the value of the card or fetching a custom html
     *  - callback_type The callback type, 'value' to fetch the card value or
     *      'html' to fetch the custom html code (optional, default value)
     *  - background The background color in hexadecimal or path to the background image for this card (optional)
     *  - background_type The background type, 'color' to set a hexadecimal background or
     *      'image' to set an image background (optional, default color)
     *  - label A string or language key appearing under the value as a label
     *  - link The link to which the card will be pointed (optional)
     *  - enabled Whether this card appears on client profiles by default
     *      (1 to enable, 0 to disable) (optional, default 1)
     */
    public function getCards()
    {
        return [
            [
                'level' => 'client',
                'callback' => ['this', 'getCardTicketCount'],
                'callback_type' => 'value',
                'background' => '#D9EDF7',
                'background_type' => 'color',
                'label' => Language::_('cerberus.client.card.title', true),
                'link' => 'plugin/cerberus/tickets/index/',
                'enabled' => 1
            ]
        ];
    }

    public function getCardTicketCount()
    {
        Loader::loadModels($this, [
            'Cerberus.CerberusTickets',
            'Cerberus.CerberusMapping',
            'AppModels.Session',
            'AppModels.Clients'
        ]);

        $this->client  = $this->Clients->get($this->Session->read('blesta_client_id'), false);

        $org_id = $this->CerberusMapping->getCerbOrg($this->client->id);
        $count = $this->CerberusTickets->getTicketCount($org_id);
        unset($count['closed']);

        $ticketCount = 0;
        foreach ($count as $status => $value) {
            $ticketCount += $value;
        }

        return $ticketCount;
    }
}
