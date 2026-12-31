<?php

// Plugin name
$lang['CerberusPlugin.name'] = 'Cerb';

// Cron
$lang['cerberus.cron.name'] = 'Cerb User Sync Jobs';
$lang['cerberus.cron.desc'] = 'Cron to handle forced / manual user sync jobs for the Cerb plugin';

// Client Area
$lang['cerberus.client.navbar.title']   = 'Helpdesk';
$lang['cerberus.client.navbar.tickets'] = 'View Tickets';
$lang['cerberus.client.navbar.open']    = 'Open a Ticket';
$lang['cerberus.client.widget.title']   = 'Helpdesk Tickets';
$lang['cerberus.client.card.title']     = 'Tickets';

// Admin Area
$lang['cerberus.admin.navbar.title']        = 'Cerb';
$lang['cerberus.admin.navbar.config']       = 'Settings';
$lang['cerberus.admin.navbar.departments']  = 'Departments';
$lang['cerberus.admin.navbar.sync']         = 'User Sync';

// Admin Area Configuration Page
$lang['cerberus.admin.config.api']              = 'Cerb API Configuration';
$lang['cerberus.admin.config.api.save']         = 'Save and Test Connection';
$lang['cerberus.admin.config.api.url']          = 'Base URL (https://example.com/rest/)';
$lang['cerberus.admin.config.api.key']          = 'API Access Key';
$lang['cerberus.admin.config.api.secret']       = 'API Secret Key';
$lang['cerberus.config.ticket.sort']            = 'Sort ticket replies in descending order (newest replies fist)';
$lang['cerberus.config.ticket.attachments']     = 'Allow file attachments in tickets and replies for logged in clients';
$lang['cerberus.config.public.human_verification']      = 'Require human verification for guests opening tickets in Public departments';
$lang['cerberus.config.public.human_verification.desc'] = 'Enabled by default. Only applies to visitors who are not logged in; logged in clients are never asked. It uses the captcha provider selected under Settings > Company > General > Human Verification. While this is enabled and no provider is configured there, Public departments show an error and guests can not open tickets.';
$lang['cerberus.config.public.attachments']             = 'Allow guests to attach files when opening a ticket in Public departments';
$lang['cerberus.config.public.attachments.desc']        = 'Disabled by default, so guests (visitors who are not logged in) can not upload files. This is separate from the setting above, which only applies to logged in clients. Guests can never add attachments after a ticket is opened.';
$lang['cerberus.config.recipients']                     = 'Allow logged in clients to add and remove ticket recipients (CC)';
$lang['cerberus.config.recipients.desc']                = 'Disabled by default. Clients can add the contacts on their account and other email addresses as participants when opening a ticket or replying, and can remove any participant except the person who opened the ticket, including participants that staff added. Cerb sends staff replies and any auto-responder to every participant.';
$lang['cerberus.config.public.recipients']              = 'Allow guests to add recipients (CC) when opening a ticket in Public departments';
$lang['cerberus.config.public.recipients.desc']         = 'Disabled by default. Guests (visitors who are not logged in) can only enter email addresses when they open the ticket, and can never change or remove them afterwards. Cerb sends staff replies and any auto-responder to every participant.';
$lang['cerberus.admin.config.message.save']     = 'Connected to Cerb Helpdesk running version: %s';
$lang['cerberus.admin.config.error.save']       = 'Failed to connect to Cerb Helpdesk: %s';

// Admin Area User Sync Page
$lang['cerberus.admin.sync.jobs']           = 'Sync Jobs';
$lang['cerberus.admin.sync.created']        = 'Created';
$lang['cerberus.admin.sync.updated']        = 'Updated';
$lang['cerberus.admin.sync.status']         = 'Status';
$lang['cerberus.admin.sync.completed']      = 'Completed';
$lang['cerberus.admin.sync.total']          = 'Total';
$lang['cerberus.admin.sync.button.create']  = 'Create Sync Job';
$lang['cerberus.admin.sync.no_jobs']        = 'No sync jobs have been created.';
$lang['cerberus.admin.sync.error.body']     = 'Sync job failed to create - empty post body';
$lang['cerberus.admin.sync.error.job']      = 'Failed to setup cronjob for user sync';
$lang['cerberus.admin.sync.notice.job']     = 'Sync job added to Blesta cron';
$lang['cerberus.admin.sync.info']           = 'User sync is only required for new installation of Blesta <strong>or</strong> Cerb. Once users are synced from Blesta to Cerb, this plugin will automatically update Cerb when users (Clients and Contacts) are updated by clients, staff or any API calls.
<br /><br />
<strong>It is important to configure custom fields in Blesta and Cerb before running user sync</strong>
<br /><br />
This a safe operation: running a sync operation will not remove/destory data in Blesta or Cerb.';

// Cron Job
$lang['cerberus.cron.sync.progress'] = 'Sync job %1$d: handled %2$d clients this run (%3$d of %4$d total), errors: %5$d';
$lang['cerberus.cron.sync.error'] = 'Sync job %1$d, client %2$d, contact %3$d: %4$s';
$lang['cerberus.cron.error.primary_contact'] = 'Failed to sync org because primary contact was not processed';

// Admin Area Departments Page
$lang['cerberus.admin.departments.button.create']           = 'Create Department';
$lang['cerberus.admin.departments.title']                   = 'Cerb Helpdesk';
$lang['cerberus.admin.departments.title.edit']              = 'Edit Department';
$lang['cerberus.admin.departments.button.edit']             = 'Edit';
$lang['cerberus.admin.departments.title.name']              = 'Name';
$lang['cerberus.admin.departments.title.description']       = 'Description';
$lang['cerberus.admin.departments.delete']                  = 'Delete';
$lang['cerberus.admin.departments.delete.confirm']          = 'Are you sure you want to remove %s department? Note: No tickets in cerb will be deleted';
$lang['cerberus.admin.departments.error.name']              = 'A department name is required.';
$lang['cerberus.admin.departments.error.description']       = 'A department description is required.';
$lang['cerberus.admin.departments.error.group_bucket']      = 'A group and bucket are required.';
$lang['cerberus.admin.departments.error.not_found']         = 'Department not found.';
$lang['cerberus.admin.departments.error.access']            = 'Select a valid access type.';
$lang['cerberus.admin.departments.error.pair']              = 'Another department already uses this group and bucket.';
$lang['cerberus.admin.departments.title.access']            = 'Access';
$lang['cerberus.admin.departments.access.standard']         = 'Standard';
$lang['cerberus.admin.departments.access.standard.desc']    = 'Logged in clients can open new tickets in this department. They can view, reply to, close, re-open and attach files to its tickets.';
$lang['cerberus.admin.departments.access.routed']           = 'Routed Only';
$lang['cerberus.admin.departments.access.routed.desc']      = 'Logged in clients can not open new tickets in this department, and it is not listed when creating a ticket. Tickets that staff or Cerb move here remain visible, and clients can still view, reply to, close, re-open and attach files to them.';
$lang['cerberus.admin.departments.access.view_only']        = 'View Only';
$lang['cerberus.admin.departments.access.public']            = 'Public';
$lang['cerberus.admin.departments.access.public.desc']       = 'Anyone can open new tickets in this department, including visitors who are not logged in. Guests enter a name and email address, pass human verification (see Settings) and can only open a ticket: they can never view, reply to or close it, and no organization is attached. Logged in clients get the same access as Standard, and their tickets are attached to their organization.';
$lang['cerberus.admin.departments.access.view_only.desc']   = 'Logged in clients can not open new tickets in this department, and it is not listed when creating a ticket. Tickets here appear in the client\'s ticket list and counts. Clients can view them and download attachments, but can not reply to, close or change them.';
$lang['cerberus.admin.departments.title.options']           = 'Options';
$lang['cerberus.admin.departments.no_results']              = 'No departments have been created.';
$lang['cerberus.admin.departments.title.group']             = 'Group';
$lang['cerberus.admin.departments.title.bucket']            = 'Bucket';
$lang['cerberus.admin.departments.title.custom_field']      = 'Custom Field Type';
$lang['cerberus.admin.departments.title.default']           = 'Default value';
$lang['cerberus.admin.departments.title.visible']           = 'Visible';
$lang['cerberus.admin.departments.title.required']          = 'Required';
$lang['cerberus.admin.departments.title.no_custom_fields']  = 'No custom fields defined in Cerb';
$lang['cerberus.admin.departments.message.created']         = '%s department created';
$lang['cerberus.admin.departments.message.edited']          = '%s department updated';
$lang['cerberus.admin.departments.message.delete']          = 'Department deleted. Note: No tickets were removed from cerb.';

// Client Area List Tickets (index)
$lang['cerberus.client.index.title.open']               = 'Open';
$lang['cerberus.client.index.title.closed']             = 'Closed';
$lang['cerberus.client.index.title.mask']               = 'Ticket ID';
$lang['cerberus.client.index.title.department']         = 'Department';
$lang['cerberus.client.index.title.updated']            = 'Updated At';
$lang['cerberus.client.index.title.legend']             = 'Ticket Status Legend';
$lang['cerberus.client.index.title.client_response']    = 'Requesting waiting for your response';
$lang['cerberus.client.index.title.staff_response']     = 'Requesting waiting for staff response ';
$lang['cerberus.client.index.button.create']            = 'Create Ticket';

$lang['cerberus.time_since.day']    = '%1$s d'; // %1$s is the number of days
$lang['cerberus.time_since.hour']   = '%1$s hr'; // %1$s is the number of hours
$lang['cerberus.time_since.minute'] = '%1$s min'; // %1$s is the number of minutes

// Client Area View Ticket
$lang['cerberus.client.ticket.message.no-org']          = 'Helpdesk has not been setup for your account. Missing organization id.';
$lang['cerberus.client.ticket.message.no-dept']         = 'Unable to locate helpdesk department in blesta -- verify if department exists.';
$lang['cerberus.client.ticket.message.404']             = 'Unable to view ticket %s';
$lang['cerberus.client.ticket.header']                  = 'Ticket';
$lang['cerberus.client.ticket.tab.info']                = 'Ticket Information';
$lang['cerberus.client.ticket.subject']                 = 'Subject';
$lang['cerberus.client.ticket.created_by']              = 'Created By';
$lang['cerberus.client.ticket.participants']            = 'Participants';
$lang['cerberus.client.ticket.service']                 = 'Service';
$lang['cerberus.client.ticket.group']                   = 'Group';
$lang['cerberus.client.ticket.status']                  = 'Status';
$lang['cerberus.client.ticket.created']                 = 'Created';
$lang['cerberus.client.ticket.updated']                 = 'Updated';
$lang['cerberus.yes']                                   = 'Yes';
$lang['cerberus.no']                                    = 'No';
$lang['cerberus.client.ticket.message.deleted']         = 'Unable to reply to ticket. Marked for deletion.';
$lang['cerberus.client.ticket.message.view-only']       = 'This ticket is view only. It can not be replied to or modified. Open a new ticket if you require assistance.';
$lang['cerberus.client.ticket.message.reply']           = 'Reply to ticket';
$lang['cerberus.client.ticket.message.placeholder']     = 'Message';
$lang['cerberus.client.ticket.button.reply']            = 'Add Reply';
$lang['cerberus.client.ticket.button.close']            = 'Close Ticket';
$lang['cerberus.client.ticket.message.close']           = 'Are you sure you want to close this ticket? You may always reopen a ticket by replying to it.';
$lang['cerberus.client.ticket.button.cancel']           = 'Cancel';
$lang['cerberus.client.tickets.message.closed']         = 'Ticket %s has been closed. Reply to re-open it.';
$lang['cerberus.client.ticket.message.attachment.404']  = 'Unable to get attachment for ticket: %s ';
$lang['cerberus.client.ticket.message.reply-added']     = 'Message reply added to ticket.';
$lang['cerberus.client.ticket.quote.expand']            = 'Expand quoted text (%d lines)';
$lang['cerberus.client.ticket.quote.expand.single']     = 'Expand quoted text (1 line)';
$lang['cerberus.client.ticket.quote.hide']              = 'Hide quoted text';

// Client Area Widget / Dashboard
$lang['cerberus.client.dashboard.open']     = 'Open Tickets';
$lang['cerberus.client.dashboard.waiting']  = 'Tickets Awaiting Your Response';

// Client Area Open Ticket
$lang['cerberus.client.department.title']               = 'Select Department';
$lang['cerberus.client.department.message.404']         = 'No departments have been created.';
$lang['cerberus.client.department.message.no_services'] =  'You do not have any services.';
$lang['cerberus.client.department.title.name']          = 'Name';
$lang['cerberus.client.department.title.email']         = 'Email';
$lang['cerberus.client.department.title.service']       = 'Services';
$lang['cerberus.client.department.title.subject']       = 'Subject';
$lang['cerberus.client.department.title.message']       = 'Message';
$lang['cerberus.client.ticket.message.created']         = 'Ticket successfully created.';

// Client Area Open Ticket (guests, Public departments)
$lang['cerberus.client.public.message.no_departments']  = 'There are no public departments available. If you are a client, please log in to open a ticket.';
$lang['cerberus.client.public.error.verification']      = 'Tickets can not be opened right now because human verification has not been configured. Please try again later.';
$lang['cerberus.client.public.error.captcha']           = 'Human verification failed. Please try again.';
$lang['cerberus.client.public.error.name.empty']        = 'Please enter your name.';
$lang['cerberus.client.public.error.name.length']       = 'Your name is too long.';
$lang['cerberus.client.public.error.email.format']      = 'Please enter a valid email address.';
$lang['cerberus.client.public.error.email.length']      = 'Your email address is too long.';
$lang['cerberus.client.public.error.subject.empty']     = 'Please enter a subject.';
$lang['cerberus.client.public.error.subject.length']    = 'The subject is too long.';
$lang['cerberus.client.public.error.message.empty']     = 'Please enter a message.';
$lang['cerberus.client.public.error.message.length']    = 'The message is too long.';
$lang['cerberus.client.public.error.field.required']    = 'Please complete all required fields.';
$lang['cerberus.client.public.error.attachment.type']   = 'Only these attachment types are allowed: %s';
$lang['cerberus.client.public.confirmation.title']      = 'Ticket Submitted';
$lang['cerberus.client.public.confirmation.message']    = 'Your ticket has been submitted. Your ticket number is %s.';

// Client Area Attachments
$lang['cerberus.client.attachments.add']                = 'Add Attachments';
$lang['cerberus.client.attachments.files']              = 'Files';
$lang['cerberus.client.attachments.add_file']           = 'Add Attachment';
$lang['cerberus.client.attachments.allowed']            = 'Allowed file types: %s';

// Client Area Recipients (CC)
$lang['cerberus.client.recipients.add']                 = 'Add Recipients';
$lang['cerberus.client.recipients.contacts']            = 'Contacts';
$lang['cerberus.client.recipients.additional']          = 'Additional Emails';
$lang['cerberus.client.recipients.add_email']           = 'Add Email';
$lang['cerberus.client.recipients.placeholder']         = 'Enter email address';
$lang['cerberus.client.recipients.error.format']        = 'Please enter valid email addresses for the recipients.';
$lang['cerberus.client.recipients.error.disabled']      = 'Recipients can not be changed.';
$lang['cerberus.client.recipients.error.remove']        = 'That recipient can not be removed.';
$lang['cerberus.client.recipients.message.removed']     = '%s has been removed from this ticket.';
$lang['cerberus.client.recipients.remove.tooltip']      = 'Remove recipient';
$lang['cerberus.client.recipients.remove.title']        = 'Remove Recipient';
$lang['cerberus.client.recipients.remove.confirm']      = 'Are you sure you want to remove %s from this ticket? They will no longer receive updates.';
$lang['cerberus.client.recipients.remove.button']       = 'Remove';

// Generic Error Messages
$lang['cerberus.admin.config.error.post']       = 'Page requires a POST method';
$lang['cerberus.admin.config.error.generic']    = 'Bad URL'; // unsure if used
