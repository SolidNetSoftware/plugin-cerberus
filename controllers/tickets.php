<?php

use Blesta\Core\Util\Captcha\Captcha;

class Tickets extends CerberusController
{
    /**
     * @var string
     */
    private $defaultSortBy          = 'updated';

    /**
     * @var string
     */
    private $defaultSortOrder       = 'desc';

    /**
     * @var string
     */
    private $defaultTicketStatus    = 'open';

    /**
     * @var array
     */
    private $ignoredFieldTypes = [
        'F',
        'X',
        'I',
        'L',
        'W',
    ];

    /**
     * @var array
     */
    private $allowedFileExtensions = [
        'jpg', 'jpeg', 'png', 'pdf', 'txt', 'odt', 'odp', 'ods', 'odg'
    ];


    /**
     * @var bool
     */
    private $guest = false;

    private $maxNameLength = 100;
    private $maxEmailLength = 254;
    private $maxSubjectLength = 255;
    private $maxMessageLength = 20000;

    protected function allowGuest()
    {
        return in_array($this->action, ['open', 'confirmation'], true);
    }

    /**
    * Setup
    */
    public function preAction()
    {
        parent::preAction();

        $this->guest = $this->allowGuest() && !($this->Session->read('blesta_client_id') > 0);

        $this->structure->setDefaultView(APPDIR);
        $this->structure->setView(null, $this->origStructureView);
        $this->view->default_view_path = APPDIR;

        Loader::loadHelpers($this, ['Date', 'Cerberus.CerberusQuotes', 'Cerberus.CerberusFormat']);
        Loader::loadComponents($this, ['Input','Record']);
        Loader::loadModels($this, [
            'Cerberus.CerberusConfig',
            'Cerberus.CerberusDepartments',
            'Cerberus.CerberusTickets',
            'Cerberus.CerberusMapping',
            'Cerberus.CerberusGroups'
        ]);

        if (!isset($this->Clients)) {
            $this->uses(['Clients']);
        }
        if (!isset($this->Contacts)) {
            $this->uses(['Contacts']);
        }

        if (!$this->guest) {
            $this->client  = $this->Clients->get($this->Session->read('blesta_client_id'), false);
            $this->contact = $this->Contacts->getByUserId($this->Session->read('blesta_id'), $this->Session->read('blesta_client_id'));
            if (empty($this->contact)) {
                $this->contact  = $this->Clients->get($this->Session->read('blesta_client_id'));
            }
        }

        $this->Date->setTimezone('UTC', $this->Companies->getSetting($this->company_id, 'timezone')->value);
    }

    public function dashboard()
    {
        $org_id = $this->CerberusMapping->getCerbOrg($this->client->id);
        $count = $this->CerberusTickets->getTicketCount($org_id);
        unset($count['closed']);

        $this->set('count', $count);
        $this->set('base_url', $this->getURL(self::PLUGIN_BASE_TKT));
        return $this->renderAjaxWidgetIfAsync();
    }

    public function index()
    {
        $status = ($this->get[0] ?? $this->defaultTicketStatus);
        $page   = (isset($this->get[1]) ? (int)$this->get[1] : 1);
        $sort   = ($this->get['sort'] ?? $this->defaultSortBy);
        $order  = ($this->get['order'] ?? $this->defaultSortOrder);

        $this->set('status', $status);
        $this->set('sort', $sort);
        $this->set('order', $order);
        $this->set('negate_order', ($order == 'asc' ? 'desc' : 'asc'));

        // get org id for client
        $org_id     = $this->CerberusMapping->getCerbOrg($this->client->id);
        if ($org_id === false) {
            $this->flashMessage('error', Language::_('cerberus.client.ticket.message.no-org', true));
            $this->redirect($this->getURL(self::PLUGIN_BASE_TKT_ERROR));
            return;
        }

        // get all ticket count
        $ticket_count = $this->CerberusTickets->getTicketCount($org_id);
        $ticket_count['open'] += $ticket_count['waiting'];

        $ticket_count_pagination = (int) $ticket_count['open'];
        if ($status == 'closed') {
            $ticket_count_pagination = (int) $ticket_count['closed'];
        }

        $this->set('ticket_count', $ticket_count);

        // get tickets for this specific page and query
        $tickets = $this->CerberusTickets->getTicketList($org_id, $status, $page, $sort, $order, Configure::get('Blesta.pagination_client')['results_per_page']);
        foreach ($tickets->results as $ticket) {
            $ticket->_updatedHuman = $this->timeSince($ticket->updated);
        }
        $this->set('tickets', $tickets);

        $paginationConfig = array_merge(
            Configure::get('Blesta.pagination_client'),
            [
                'total_results' => $ticket_count_pagination,
                'uri' => $this->getURL(self::PLUGIN_BASE_TKT) . $status . '/[p]/',
                'params' => ['sort' => $sort, 'order' => $order]
            ]
        );
        $this->setPagination($this->get, $paginationConfig);

        $colors = [
            'open'    => Configure::get('cerberus.ticket.color.open'),
            'waiting' => Configure::get('cerberus.ticket.color.waiting'),
            'closed'  => Configure::get('cerberus.ticket.color.closed'),
            'deleted' => Configure::get('cerberus.ticket.color.deleted')
        ];
        $this->set('colors', $colors);
        $this->set('base_url_tkt', $this->getURL(self::PLUGIN_BASE_TKT));
        $this->set('base_url_tkt_open', $this->getURL(self::PLUGIN_BASE_TKT_OPEN));
        $this->set('base_url_tkt_view', $this->getURL(self::PLUGIN_BASE_TKT_VIEW));

        return $this->renderAjaxWidgetIfAsync(isset($this->get[1]) || isset($this->get['sort']));
    }


    // Grab a list of custom fields we setup in admin panel. Then get
    // those from Cerb
    private function getConfiguredFields($department_id)
    {
        $this->CerberusDepartments->id = $department_id;
        $configured_fields = json_decode($this->CerberusDepartments->get()->custom_fields, true);
        $cerb_fields = $this->CerberusTickets->getCustomFields($configured_fields);

        if (!empty($configured_fields)) {
            foreach ($cerb_fields->results as $result) {
                $result->required = $configured_fields[$result->id];
            }
        }

        $view = $this->partial('cfajax', [
            'fields' => (empty($configured_fields)) ? [] : $cerb_fields->results,
            'ignoredFieldTypes' => $this->ignoredFieldTypes
        ]);


        return $view;
    }

    public function open()
    {
        $department_id  = (isset($this->get[0])) ? $this->get[0] : false;
        $allowed        = $this->guest
            ? [CerberusDepartments::ACCESS_PUBLIC]
            : [CerberusDepartments::ACCESS_STANDARD, CerberusDepartments::ACCESS_PUBLIC];

        // Only standard and public departments accept new tickets, and guests only public ones
        if (
            ($department_id !== false || !empty($this->post))
            && !in_array($this->CerberusDepartments->getAccessById($department_id), $allowed, true)
        ) {
            $this->flashMessage('error', Language::_('cerberus.client.ticket.message.no-dept', true));
            $this->redirect($this->getURL(self::PLUGIN_BASE_TKT_OPEN));
            return;
        }

        $departments = array_filter($this->CerberusDepartments->getAll(), function ($department) use ($allowed) {
            return in_array($department->access, $allowed, true);
        });

        $config = $this->CerberusConfig->get();
        $captcha = null;
        if ($this->guest && !empty($departments) && $config->humanVerificationRequired()) {
            $captcha = $this->getCaptcha();
            if ($captcha === null) {
                $this->setMessage('error', Language::_('cerberus.client.public.error.verification', true));
                $this->setVariables(['departments' => [], 'blocked' => true, 'base_url_tkt_open' => $this->getURL(self::PLUGIN_BASE_TKT_OPEN)]);
                return;
            }
        }

        // Default case: Show a list of departments to select
        if ($department_id === false && empty($this->post)) {
            $this->setVariables([
                'departments'       => $departments,
                'guest'             => $this->guest,
                'base_url_tkt_open' => $this->getURL(self::PLUGIN_BASE_TKT_OPEN)
            ]);
            return;
        }

        $allow_attachments = $this->guest ? $config->guestAttachmentsAllowed() : (bool) $config->attachments_allowed;
        $recipients_enabled = $this->guest ? $config->guestRecipientsAllowed() : $config->recipientsAllowed();
        $contacts = $recipients_enabled ? $this->getContactOptions() : [];
        $this->CerberusDepartments->id = $department_id;
        $department = $this->CerberusDepartments->get();

        $errors = [];
        $recipients = [];
        if (!empty($this->post)) {
            if ($this->guest) {
                $this->post = $this->sanitizeGuestInput($this->post);
                $errors = $this->validateGuestTicket($this->post, $captcha, $department, $allow_attachments);
            }
            if ($recipients_enabled) {
                $own_email = $this->guest ? $this->post['email'] : $this->contact->email;
                $recipients = $this->parseRecipients($this->post, $contacts, [$own_email], $errors);
            }
            if (empty($errors) && $this->guest) {
                $this->createGuestTicket($department, $allow_attachments, $recipients);
                return;
            }
            if (!empty($errors)) {
                $this->setMessage('error', $errors, false, null, false);
                $this->set('vars', $this->post);
            }
        }

        // Department selected and show the form
        if (empty($this->post) || $this->guest || !empty($errors)) {
            Loader::loadModels($this, [
                'App.Services'
            ]);

            // Format services to array for fieldSelect
            $services = [];
            if (!$this->guest) {
                foreach ($this->Services->getAllByClient($this->client->id, 'all') as $service) {
                    $services[$service->id] = sprintf('[%s] %s - %s', $this->Html->_($service->status, true), $this->Html->_($service->name, true), $this->Html->_($service->package->name, true));
                }
            }

            $this->setVariables([
                'departments'       => null,
                'department_id'     => $department_id,
                'guest'             => $this->guest,
                'captcha'           => $captcha === null ? '' : $captcha->buildHtml(),
                'contact'           => $this->contact ?? null,
                'services'          => $services,
                'cf_to_form'        => $this->getConfiguredFields($department_id),
                'allow_attachments' => $allow_attachments,
                'recipients_enabled' => $recipients_enabled,
                'options_form'      => $this->getTicketOptions($contacts, $recipients_enabled, $allow_attachments),
                'allowedFileExtensions' => $this->allowedFileExtensions,
                'base_url_tkt_open' => $this->getURL(self::PLUGIN_BASE_TKT_OPEN)
            ]);
            return;
        }

        // Create ticket
        $attachments  = $allow_attachments ? $this->checkAndValidateAttachments($this->files) : [];
        $customFields = $this->extractCustomFields($this->post, $department);
        $this->appendRequiredCustomFields($customFields, $this->post);

        // get org id for client
        $org_id = $this->CerberusMapping->getCerbOrg($this->client->id);
        if ($org_id === false) {
            $this->flashMessage('error', Language::_('cerberus.client.ticket.message.no-org', true));
            $this->redirect($this->getURL(self::PLUGIN_BASE_TKT_ERROR));
            return;
        }

        $emailTo = $this->CerberusGroups->getGroupOrBucketEmail($department->bucket);

        $ticket_mask = $this->CerberusTickets->createTicket(
            $emailTo,
            $this->contact,
            $attachments,
            $customFields,
            $department,
            $org_id,
            $this->post['subject'],
            $this->post['message'],
            $recipients
        );

        $this->flashMessage('message', Language::_('cerberus.client.ticket.message.created', true));
        $this->redirect($this->getURL(self::PLUGIN_BASE_TKT_VIEW . $ticket_mask . '/'));
    }

    public function confirmation()
    {
        $ticket_mask = $this->Session->read('cerberus_guest_ticket');
        if (!$this->guest || empty($ticket_mask)) {
            $this->redirect($this->getURL($this->guest ? self::PLUGIN_BASE_TKT_OPEN : self::PLUGIN_BASE_TKT));
            return;
        }

        $this->set('ticket_mask', $ticket_mask);
    }

    /**
     * @param array $exclude_emails Addresses that must not be offered (e.g. current participants)
     * @return array The contacts of the client's account (including the primary one) other than the logged in
     *  contact, keyed by contact id, each with an email and a label
     */
    private function getContactOptions(array $exclude_emails = [])
    {
        if ($this->guest) {
            return [];
        }

        $exclude = array_map('strtolower', array_merge($exclude_emails, [(string) ($this->contact->email ?? '')]));
        $options = [];
        foreach ($this->Contacts->getAll($this->client->id) as $contact) {
            $email = strtolower(trim((string) $contact->email));
            if ($email === '' || in_array($email, $exclude, true)) {
                continue;
            }

            $name = trim($contact->first_name . ' ' . $contact->last_name);
            $options[$contact->id] = (object) ['email' => $email, 'label' => $name === '' ? $email : $name . ' <' . $email . '>'];
        }

        return $options;
    }

    private function getTicketOptions(array $contacts, $recipients_enabled, $allow_attachments)
    {
        if (!$recipients_enabled && !$allow_attachments) {
            return '';
        }

        return $this->partial('ticket_options', [
            'recipients_enabled' => $recipients_enabled,
            'allow_attachments' => $allow_attachments,
            'allowed_extensions' => $this->guest ? $this->allowedFileExtensions : [],
            'contacts' => $contacts,
            'selected_contacts' => array_filter((array) ($this->post['contacts'] ?? []), 'is_scalar'),
            'typed' => array_values(array_filter((array) ($this->post['recipients'] ?? []), 'is_string'))
        ]);
    }

    /**
     * @param array $post The submitted data: "contacts" holds contact ids, "recipients" typed email addresses
     * @param array $contacts The contacts the submitter may pick, as returned by getContactOptions()
     * @param array $exclude Addresses to leave out (the submitter and current participants)
     * @param array $errors Receives a message when a typed address is not a valid email address
     * @return array The lowercased, unique email addresses to add as participants
     */
    private function parseRecipients(array $post, array $contacts, array $exclude, array &$errors)
    {
        $emails = [];
        foreach ((array) ($post['contacts'] ?? []) as $contact_id) {
            if (is_scalar($contact_id) && isset($contacts[$contact_id])) {
                $emails[] = $contacts[$contact_id]->email;
            }
        }

        foreach ((array) ($post['recipients'] ?? []) as $address) {
            $address = is_string($address) ? strtolower(trim(preg_replace('/[\x00-\x1F\x7F\s]+/u', ' ', $address) ?? '')) : '';
            if ($address === '') {
                continue;
            }
            if (strlen($address) > $this->maxEmailLength || !filter_var($address, FILTER_VALIDATE_EMAIL)) {
                $errors['recipients']['format'] = Language::_('cerberus.client.recipients.error.format', true);
                continue;
            }
            $emails[] = $address;
        }

        return array_values(array_diff(array_unique($emails), array_map('strtolower', $exclude)));
    }

    /**
     * @return mixed The company's human verification, null when none is configured
     */
    private function getCaptcha()
    {
        return Captcha::get();
    }

    private function sanitizeGuestInput(array $post)
    {
        $line = function ($value) {
            $value = is_string($value) ? $value : '';
            return trim(preg_replace('/[\x00-\x1F\x7F\s]+/u', ' ', $value) ?? '');
        };

        $clean = [
            'name'          => $line(str_replace(['<', '>', '"', '\\', '@'], ' ', $line($post['name'] ?? ''))),
            'email'         => $line($post['email'] ?? ''),
            'subject'       => $line($post['subject'] ?? ''),
            'message'       => trim(preg_replace('/[^\P{Cc}\t\n]/u', '', str_replace(["\r\n", "\r"], "\n", is_string($post['message'] ?? null) ? $post['message'] : '')) ?? ''),
        ];

        foreach ($post as $key => $value) {
            if (is_string($value) && preg_match('/^custom_\d+$/', $key)) {
                $clean[$key] = $line($value);
            }
        }
        if (isset($post['recipients']) && is_array($post['recipients'])) {
            $clean['recipients'] = array_map($line, $post['recipients']);
        }
        foreach (['g-recaptcha-response', 'h-captcha-response', 'cf-turnstile-response', 'phrase', '_csrf_token'] as $key) {
            if (isset($post[$key]) && is_string($post[$key])) {
                $clean[$key] = $post[$key];
            }
        }

        return $clean;
    }

    private function validateGuestTicket(array $data, $captcha, $department, $allow_attachments)
    {
        if ($captcha !== null && !Captcha::validate($captcha, $data)) {
            return ['captcha' => ['invalid' => Language::_('cerberus.client.public.error.captcha', true)]];
        }

        $this->Input->setRules([
            'name' => [
                'empty' => ['rule' => 'isEmpty', 'negate' => true, 'message' => Language::_('cerberus.client.public.error.name.empty', true)],
                'length' => ['rule' => ['maxLength', $this->maxNameLength], 'message' => Language::_('cerberus.client.public.error.name.length', true)]
            ],
            'email' => [
                'format' => ['rule' => 'isEmail', 'message' => Language::_('cerberus.client.public.error.email.format', true)],
                'length' => ['rule' => ['maxLength', $this->maxEmailLength], 'message' => Language::_('cerberus.client.public.error.email.length', true)]
            ],
            'subject' => [
                'empty' => ['rule' => 'isEmpty', 'negate' => true, 'message' => Language::_('cerberus.client.public.error.subject.empty', true)],
                'length' => ['rule' => ['maxLength', $this->maxSubjectLength], 'message' => Language::_('cerberus.client.public.error.subject.length', true)]
            ],
            'message' => [
                'empty' => ['rule' => 'isEmpty', 'negate' => true, 'message' => Language::_('cerberus.client.public.error.message.empty', true)],
                'length' => ['rule' => ['maxLength', $this->maxMessageLength], 'message' => Language::_('cerberus.client.public.error.message.length', true)]
            ]
        ]);
        $this->Input->validates($data);
        $errors = $this->Input->errors() ?: [];

        $configured = json_decode($department->custom_fields ?? '[]', true) ?: [];
        foreach ($configured as $id => $required) {
            if ($required === true && empty($data['custom_' . $id])) {
                $errors['custom_' . $id]['required'] = Language::_('cerberus.client.public.error.field.required', true);
            }
        }

        if ($allow_attachments) {
            if ($this->hasDisallowedAttachment($this->files)) {
                $errors['attachments']['type'] = sprintf(Language::_('cerberus.client.public.error.attachment.type', true), implode(', ', $this->allowedFileExtensions));
            }
        }

        return $errors;
    }

    private function createGuestTicket($department, $allow_attachments, array $recipients = [])
    {
        $contact = (object) [
            'email'      => $this->post['email'],
            'first_name' => $this->post['name'],
            'last_name'  => ''
        ];
        $attachments = $allow_attachments ? $this->checkAndValidateAttachments($this->files, true) : [];

        $ticket_mask = $this->CerberusTickets->createTicket(
            $this->CerberusGroups->getGroupOrBucketEmail($department->bucket),
            $contact,
            $attachments,
            $this->extractCustomFields($this->post, $department),
            $department,
            null,
            $this->post['subject'],
            $this->post['message'],
            $recipients
        );

        $this->Session->write('cerberus_guest_ticket', $ticket_mask);
        $this->redirect($this->getURL(self::CLIENT_PLUGIN_BASE . 'tickets/confirmation/'));
    }

    private function appendRequiredCustomFields(&$customFields, $data)
    {
        $service_url =  $this->base_url . 'admin/clients/editservice/'  . $this->contact->id . '/' . $data['service_id'] . '/';
        $client_url  =  $this->base_url . 'admin/clients/editcontact/'  . $this->contact->id . '/' . $this->contact->contact_id . '/';

        $this->CerberusTickets->fillTktCustomFields($client_url, $service_url, $customFields);
    }

    private function extractCustomFields(array $input, $department)
    {
        $fields = [];
        $configured = json_decode($department->custom_fields ?? '[]', true) ?: [];

        foreach ($input as $key => $value) {
            // only the custom fields configured for the department are accepted
            if (
                preg_match('/^custom_(\d+)$/', $key, $match) && isset($configured[$match[1]])
                && !empty($value)
            ) {
                $fields[] = ['fields[' . $key . ']', $value];
            }
        }

        return $fields;
    }

    # TODO FIXME:   maybe support validating attachment types via mime headers
    #               text/plain, application/pdf, application/vnd.oasis.opendocument.text, etc.
    private function hasDisallowedAttachment(array $attachments)
    {
        foreach ($attachments['attachments']['name'] ?? [] as $key => $name) {
            $extension = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
            if (($attachments['attachments']['error'][$key] ?? 4) == 0 && !in_array($extension, $this->allowedFileExtensions, true)) {
                return true;
            }
        }

        return false;
    }

    private function checkAndValidateAttachments(array $attachments = [], $guest = false)
    {
        $validAttachments = [];
        if (empty($attachments['attachments']['error']) || !is_array($attachments['attachments']['error'])) {
            return $validAttachments;
        }

        foreach ($attachments['attachments']['error'] as $key => $value) {
            if ($value != 0) { // have errors
                continue;
            }

            $validAttachments[] = [
                'name'      => $this->createSafeFileName($attachments['attachments']['name'][$key]),
                'type'      => $guest
                    ? (finfo_file(finfo_open(FILEINFO_MIME_TYPE), $attachments['attachments']['tmp_name'][$key]) ?: 'application/octet-stream')
                    : $attachments['attachments']['type'][$key],
                'tmp_name'  => $attachments['attachments']['tmp_name'][$key],
                'error'     => $attachments['attachments']['error'][$key],
                'size'      => $attachments['attachments']['size'][$key]
            ];
        }

        return $validAttachments;
    }

    private function createSafeFileName(string $filename): string
    {
        // Strip all whitespaces first
        $temp = trim($filename);

        // Replace all spacing (unicode included) with underscores
        // On Apple's OSX devices, some screenshots files include
        // unicode characters like dash and spaces and contain
        // characters like \\xE2 and \\x80 and \\xAF
        $temp = preg_replace('/\s+/u', '_', $temp);

        // Remove anything that is NOT alphanumeric, a dot, a dash,
        // or an underscore and replace it with an underscore. This
        // is a failsafe to ensure any weird symbols, emojis, or
        // shell-unsafe characters are stripped.
        return preg_replace('/[^a-zA-Z0-9.\-_]/', '_', $temp);
    }

    public function view()
    {
        $ticket_mask = (isset($this->get[0])) ? $this->get[0] : false;
        $org_id = $this->CerberusMapping->getCerbOrg($this->client->id);
        $ticket = $this->CerberusTickets->getTicket($ticket_mask, $org_id);

        // The ticket must exist, belong to the client's org and be in a group and bucket assigned to a department
        if ($ticket_mask == false || $ticket->count == 0) {
            $this->flashMessage('error', sprintf(Language::_('cerberus.client.ticket.message.404', true), $ticket_mask));
            $this->redirect($this->getURL(self::PLUGIN_BASE_TKT));
            return;
        }
        if ($org_id === false) {
            $this->flashMessage('error', Language::_('cerberus.client.ticket.message.no-org', true));
            $this->redirect($this->getURL(self::PLUGIN_BASE_TKT_ERROR));
            return;
        }

        // The ticket was found, so its group and bucket belong to a department of this company
        $this->CerberusDepartments->group = $ticket->results[0]->group_id;
        $this->CerberusDepartments->bucket = $ticket->results[0]->bucket_id;
        $blesta_department = $this->CerberusDepartments->get();

        $order_by = ($this->CerberusConfig->get()->sort_descending) ? 'desc' : 'asc';
        $messages = $this->CerberusTickets->getTicketMessages($ticket->results[0]->id, true, $order_by);
        foreach ($messages->results as $key => $value) {
            if (!empty($value->attachments)) {
                foreach ($value->attachments as $attachment) {
                    $attachment->file_size_human = $this->CerberusFormat->humanFilesize($attachment->file_size);
                }
            }
        }

        $ticket->results[0]->status_label = $this->CerberusFormat->statusToLabel($ticket->results[0]->status);
        $fields = $this->CerberusTickets->getCustomFields();

        $show_fields = json_decode($blesta_department->custom_fields ?? '[]', true) ?: [];
        foreach ($fields->results as $field) {
            if (
                isset($show_fields[$field->id]) && /*$show_fields[$field->id] &&*/
                property_exists($ticket->results[0], 'custom_' . $field->id) && !empty($ticket->results[0]->{'custom_' . $field->id})
            ) {
                $ticket->results[0]->fields[] = [
                    'id'    => $field->id,
                    'label' => 'custom_' . $field->id,
                    'name'  => $field->name,
                    'type'  => $field->type,
                    'value' => $ticket->results[0]->{'custom_' . $field->id}
                ];
            }
        }

        $hiddenServiceFields = $this->CerberusTickets->getTktCustomFieldNumbers();
        $customService = 0;
        $ticketService = new stdClass();
        $customService = $hiddenServiceFields[Configure::get('cerberus.tktCustomFieldName.service_url')];

        if ($customService != 0) {
            $ticketService = $this->getServiceFromURL($ticket->results[0]->{'custom_' . $customService});
        }


        $recipients_enabled = $this->CerberusConfig->get()->recipientsAllowed();
        $allow_attachments = (bool) $this->CerberusConfig->get()->attachments_allowed;
        $participant_emails = array_map(function ($participant) {
            return $participant->email;
        }, (array) $ticket->results[0]->requesters);

        $this->setVariables([
            'ticket'                => $ticket->results[0],
            'view_only'             => ($blesta_department->access == CerberusDepartments::ACCESS_VIEW_ONLY),
            'recipients_enabled'    => $recipients_enabled,
            'options_form'          => $this->getTicketOptions(
                $recipients_enabled ? $this->getContactOptions($participant_emails) : [],
                $recipients_enabled,
                $allow_attachments
            ),
            'sender_id'             => $ticket->results[0]->initial_message_sender_id ?? 0,
            'base_url_tkt_remove'   => $this->getURL(self::PLUGIN_BASE_TKT_REMOVE),
            'messages'              => $messages->results,
            'service'               => $ticketService,

            'base_url_tkt_reply'    => $this->getURL(self::PLUGIN_BASE_TKT_REPLY),
            'base_url_tkt_atchs'    => $this->getURL(self::PLUGIN_BASE_TKT_ATCHS),

            'fields'                => $fields
        ]);
    }

    public function attachments()
    {
        Loader::loadModels($this, [
            'Cerberus.CerberusAttachments'
        ]);

        // get org id for client
        $org_id = $this->CerberusMapping->getCerbOrg($this->client->id);
        if ($org_id === false) {
            $this->flashMessage('error', Language::_('cerberus.client.ticket.message.no-org', true));
            $this->redirect($this->getURL(self::PLUGIN_BASE_TKT_ERROR));
            return;
        }


        $ticket_mask    = (isset($this->get[0])) ? $this->get[0] : 0;
        $attachment_id  = (isset($this->get[1])) ? $this->get[1] : 0;
        $ticket = $this->CerberusTickets->getTicket($ticket_mask, $org_id);
        $attachment = $this->CerberusAttachments->getAttachment($attachment_id);


        if ($ticket_mask == false || $attachment_id == false || $ticket->count == 0 || $attachment->count == 0) {
            $this->flashMessage('error', sprintf(Language::_('cerberus.client.ticket.message.attachment.404', true), $ticket_mask));
            $this->redirect($this->getURL(self::PLUGIN_BASE_TKT));
            return;
        }

        $messages = $this->CerberusTickets->getTicketMessages($ticket->results[0]->id);

        foreach ($messages->results as $key => $reply) {
            if (empty($reply->attachments) || !property_exists($reply->attachments, $attachment_id)) {
                continue;
            }

            $this->components(['Download']);
            $this->Download->setContentType($attachment->results[0]->mime_type);
            $this->Download->downloadData($attachment->results[0]->name, $this->CerberusAttachments->getAttachmentData($attachment_id));

            return false;
        }

        $this->flashMessage('error', sprintf(Language::_('cerberus.client.ticket.message.attachment.404', true), $ticket_mask));
        $this->redirect($this->getURL(self::PLUGIN_BASE_TKT));
    }

    public function reply()
    {
        // get org id for client
        $org_id = $this->CerberusMapping->getCerbOrg($this->client->id);
        if ($org_id === false) {
            $this->flashMessage('error', Language::_('cerberus.client.ticket.message.no-org', true));
            $this->redirect($this->getURL(self::PLUGIN_BASE_TKT_ERROR));
            return;
        }

        $ticket_mask = (isset($this->get[0])) ? $this->get[0] : 0;
        $ticket = $this->CerberusTickets->getTicket($ticket_mask, $org_id);

        if (
            $ticket_mask == false || $ticket->count == 0 || empty($this->post) || !isset($this->post['action'])
            || ($this->post['action'] != 'reply' && $this->post['action'] != 'close')
        ) {
            $this->flashMessage('error', sprintf(Language::_('cerberus.client.ticket.message.404', true), $ticket_mask));
            $this->redirect($this->getURL(self::PLUGIN_BASE_TKT));
            return;
        }

        if ($this->CerberusDepartments->getAccess($ticket->results[0]->group_id, $ticket->results[0]->bucket_id) == CerberusDepartments::ACCESS_VIEW_ONLY) {
            $this->flashMessage('error', Language::_('cerberus.client.ticket.message.view-only', true));
            $this->redirect($this->getURL(self::PLUGIN_BASE_TKT_VIEW) . $ticket_mask . '/');
            return;
        }

        $recipients = [];
        if ($this->post['action'] == 'reply' && $this->CerberusConfig->get()->recipientsAllowed()) {
            $existing = array_map(function ($participant) {
                return $participant->email;
            }, (array) $ticket->results[0]->requesters);
            $errors = [];
            $recipients = $this->parseRecipients(
                $this->post,
                $this->getContactOptions($existing),
                array_merge($existing, [$this->contact->email]),
                $errors
            );
            if (!empty($errors)) {
                $this->flashMessage('error', Language::_('cerberus.client.recipients.error.format', true));
                $this->redirect($this->getURL(self::PLUGIN_BASE_TKT_VIEW) . $ticket_mask . '/');
                return;
            }
        }

        $ticket_id = $ticket->results[0]->id;

        if ($this->post['action'] == 'close') {
            $this->CerberusTickets->changeTicketStatus($ticket_id, 'c');
            $this->flashMessage('notice', sprintf(Language::_('cerberus.client.tickets.message.closed', true), $ticket_mask));
        } elseif ($this->post['action'] == 'reply') {
            $ticket_subject = sprintf('Re: [#%s] %s', $ticket_mask, $ticket->results[0]->subject);
            if (property_exists($ticket->results[0], 'bucket_replyto_email')) {
                $reply_to = $ticket->results[0]->bucket_replyto_email;
            } else {
                $reply_to = $ticket->results[0]->group_replyto_email;
            }

            $message_id = $ticket->results[0]->latest_message_id;
            $in_reply_to = $ticket->results[0]->latest_message_headers->{'message-id'};

            $attachments = $this->CerberusConfig->get()->attachments_allowed ? $this->checkAndValidateAttachments($this->files) : [];
            $this->CerberusTickets->addReply($ticket_id, $in_reply_to, $reply_to, $this->contact, $attachments, $ticket_subject, $this->post['message'], $recipients);

            $this->flashMessage('notice', Language::_('cerberus.client.ticket.message.reply-added', true));
        }

        $this->redirect($this->getURL(self::PLUGIN_BASE_TKT_VIEW . $ticket_mask));
    }

    public function removerecipient()
    {
        $ticket_mask = (isset($this->get[0])) ? $this->get[0] : 0;
        $address_id = (int) ($this->post['participant'] ?? 0);

        $org_id = $this->CerberusMapping->getCerbOrg($this->client->id);
        if ($org_id === false) {
            $this->flashMessage('error', Language::_('cerberus.client.ticket.message.no-org', true));
            $this->redirect($this->getURL(self::PLUGIN_BASE_TKT_ERROR));
            return;
        }

        $ticket = $this->CerberusTickets->getTicket($ticket_mask, $org_id);
        if ($ticket_mask == false || $ticket->count == 0 || empty($this->post) || $address_id <= 0) {
            $this->flashMessage('error', sprintf(Language::_('cerberus.client.ticket.message.404', true), $ticket_mask));
            $this->redirect($this->getURL(self::PLUGIN_BASE_TKT));
            return;
        }

        $view_url = $this->getURL(self::PLUGIN_BASE_TKT_VIEW) . $ticket_mask . '/';
        $result = $ticket->results[0];
        $participants = (array) $result->requesters;

        if (!$this->CerberusConfig->get()->recipientsAllowed()) {
            $this->flashMessage('error', Language::_('cerberus.client.recipients.error.disabled', true));
        } elseif ($this->CerberusDepartments->getAccess($result->group_id, $result->bucket_id) == CerberusDepartments::ACCESS_VIEW_ONLY) {
            $this->flashMessage('error', Language::_('cerberus.client.ticket.message.view-only', true));
        } elseif (!isset($participants[$address_id]) || $address_id == ($result->initial_message_sender_id ?? 0)) {
            $this->flashMessage('error', Language::_('cerberus.client.recipients.error.remove', true));
        } else {
            $this->CerberusTickets->removeParticipant($result->id, $address_id);
            $this->flashMessage('notice', sprintf(Language::_('cerberus.client.recipients.message.removed', true), $participants[$address_id]->email));
        }

        $this->redirect($view_url);
    }

    public function error()
    {
    }
}
