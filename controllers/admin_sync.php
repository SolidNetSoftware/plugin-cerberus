<?php

class AdminSync extends CerberusController
{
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
            'Cerberus.CerberusSync',
            'AppModel.Clients'
        ]);
    }

    public function index()
    {
        $this->setVariables(
            [
                'sync_jobs' => $this->CerberusSync->getAllJobs(),
                'base_url' => $this->getURL(self::PLUGIN_BASE_SYNC),
                'base_url_sync_create' => $this->getURL(self::PLUGIN_BASE_SYNC_CREATE)
            ]
        );
    }

    public function create()
    {
        if (empty($this->post) || !array_key_exists('create-sync', $this->post)) {
            $this->flashMessage('error', Language::_('cerberus.admin.sync.error.body', true));
            $this->redirect($this->getURL(self::PLUGIN_BASE_SYNC));
        }

        // Attempt to create sync job
        if (!$this->CerberusSync->createJob()) {
            $this->flashMessage('error', Language::_('cerberus.admin.sync.error.job', true));
            $this->redirect($this->getURL(self::PLUGIN_BASE_SYNC));
        }

        $this->flashMessage('message', Language::_('cerberus.admin.sync.notice.job', true));
        $this->redirect($this->getURL(self::PLUGIN_BASE_SYNC));
    }
}
