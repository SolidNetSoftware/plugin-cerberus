<?php

class AdminDepartments extends CerberusController
{
    private $ignoreFields = [
        'F', 'I', 'X', 'L', 'W'
    ];

    public function preAction()
    {
        parent::preAction();

        $this->requireLogin();
        $this->structure->setDefaultView(APPDIR);
        $this->structure->setView(null, $this->origStructureView);
        $this->view->setView(null, 'Cerberus.default');

        // Load required elements
        Loader::loadComponents($this, ['Input']);
        Loader::loadHelpers($this, ['Form', 'Html', 'Widget']);
        Loader::loadModels($this, [
            'Cerberus.CerberusConfig',
            'Cerberus.CerberusDepartments',
            'Cerberus.CerberusTickets',
            'Cerberus.CerberusGroups'
        ]);
    }

    public function index()
    {
        $sort  = ($this->get['sort'] ?? 'id');
        $order = ($this->get['order'] ?? 'asc');

        $this->set('sort', $sort);
        $this->set('order', $order);
        $this->set('negate_order', ($order == 'asc' ? 'desc' : 'asc'));

        $this->setVariables([
            'base_url' => $this->getURL(self::PLUGIN_BASE_CONFIG),
            'base_url_dept' => $this->getURL(self::PLUGIN_BASE_DEPT),
            'base_url_dept_add' => $this->getURL(self::PLUGIN_BASE_DEPT_ADD),
            'base_url_dept_edit' => $this->getURL(self::PLUGIN_BASE_DEPT_EDIT),
            'base_url_dept_delete' => $this->getURL(self::PLUGIN_BASE_DEPT_DELETE),
            'departments' => $this->CerberusDepartments->getAll([$sort => $order])
        ]);

        return $this->renderAjaxWidgetIfAsync(isset($this->get[0]) || isset($this->get['sort']));
    }

    // might be able to use /records/search .. some how?
    public function add()
    {
        $saved = new stdClass();

        if (!empty($this->post)) {
            $data = $this->prepareData($this->post);
            $errors = $this->validate($data);

            if (empty($errors)) {
                $this->CerberusDepartments->load($data, false);
                $this->CerberusDepartments->upsert();

                $this->flashMessage('message', sprintf(Language::_('cerberus.admin.departments.message.created', true), $data['name']));
                $this->redirect($this->getURL(self::PLUGIN_BASE_DEPT));
            }

            $this->setMessage('error', $errors, false, null, false);
            $saved = (object) $data;
        }

        $this->renderForm($saved, Language::_('cerberus.admin.departments.button.create', true));
    }

    public function edit()
    {
        // Pull information about a department
        if (!empty($this->get) && empty($this->post) && isset($this->get[0])) {
            $this->CerberusDepartments->id = $this->get[0];
            $department = $this->CerberusDepartments->get();
            if (empty($department->name)) {
                $this->flashMessage('error', Language::_('cerberus.admin.config.error.post', true));
                $this->redirect($this->getURL(self::PLUGIN_BASE_DEPT));
            }
            $this->renderForm($department, Language::_('cerberus.admin.departments.title.edit', true));

        // Update existing department
        } elseif (!empty($this->get) && !empty($this->post) && isset($this->get[0])) {
            if ($this->CerberusDepartments->getAccessById($this->get[0]) === null) {
                $this->flashMessage('error', Language::_('cerberus.admin.departments.error.not_found', true));
                $this->redirect($this->getURL(self::PLUGIN_BASE_DEPT));
            }

            $data = $this->prepareData($this->post);
            $data['id'] = $this->get[0];
            $errors = $this->validate($data, $data['id']);

            if (empty($errors)) {
                $this->CerberusDepartments->load($data, false);
                $this->CerberusDepartments->upsert();

                $this->flashMessage('message', sprintf(Language::_('cerberus.admin.departments.message.edited', true), $data['name']));
                $this->redirect($this->getURL(self::PLUGIN_BASE_DEPT));
            }

            $this->setMessage('error', $errors, false, null, false);
            $this->renderForm((object) $data, Language::_('cerberus.admin.departments.title.edit', true));
        } else {
            // return error
            $this->flashMessage('error', Language::_('cerberus.admin.config.error.post', true));
            $this->redirect($this->getURL(self::PLUGIN_BASE_DEPT));
        }
    }

    public function delete()
    {
        if (!empty($this->post) && array_key_exists('id', $this->post)) {
            if ($this->CerberusDepartments->getAccessById($this->post['id']) === null) {
                $this->flashMessage('error', Language::_('cerberus.admin.departments.error.not_found', true));
            } else {
                $this->CerberusDepartments->delete($this->post['id']);
                $this->flashMessage('message', Language::_('cerberus.admin.departments.message.delete', true));
            }
        }

        $this->redirect($this->getURL(self::PLUGIN_BASE_DEPT));
    }

    private function renderForm($savedValues, $widgetText)
    {
        $this->setVariables([
            'base_url' => $this->getURL(self::PLUGIN_BASE_DEPT),
            'base_url_dept' => $this->getURL(self::PLUGIN_BASE_DEPT),
            'ignoreFields' => $this->ignoreFields,
            'groups_buckets' => $this->CerberusGroups->getAllBuckets(),
            'custom_fields' => $this->CerberusTickets->getCustomFields(),
            'savedValues' => $savedValues,
            'widgetText' => $widgetText
        ]);
        $this->render('admin_departments_crud');
    }

    private function validate(array $data, $exclude_id = null)
    {
        $errors = [];

        if ($data['name'] === '') {
            $errors['name']['empty'] = Language::_('cerberus.admin.departments.error.name', true);
        }
        if ($data['description'] === '') {
            $errors['description']['empty'] = Language::_('cerberus.admin.departments.error.description', true);
        }
        if ($data['group'] === '' || $data['bucket'] === '') {
            $errors['bucket']['empty'] = Language::_('cerberus.admin.departments.error.group_bucket', true);
        }
        if (!in_array($data['access'], $this->CerberusDepartments->getAccessTypes(), true)) {
            $errors['access']['valid'] = Language::_('cerberus.admin.departments.error.access', true);
        }
        if (empty($errors['bucket']) && $this->CerberusDepartments->pairExists($data['group'], $data['bucket'], $exclude_id)) {
            $errors['bucket']['unique'] = Language::_('cerberus.admin.departments.error.pair', true);
        }

        return $errors;
    }

    private function prepareData(array $data)
    {
        $custom_fields = [];
        if (isset($data['customfields'])) {
            foreach ($data['customfields'] as $cfKey => $cfValue) {
                // determine if custom field is required or not
                if (isset($data['required_customfield']) && array_key_exists($cfKey, $data['required_customfield'])) {
                    $custom_fields[$cfKey] = true;
                } else {
                    $custom_fields[$cfKey] = false;
                }
            }
        }

        return [
            'name' => trim($data['name'] ?? ''),
            'description' => trim($data['description'] ?? ''),
            'group' => $data['group'] ?? '',
            'bucket' => $data['bucket'] ?? '',
            'access' => $data['access'] ?? CerberusDepartments::ACCESS_STANDARD,
            'custom_fields' => json_encode($custom_fields)
        ];
    }
}
