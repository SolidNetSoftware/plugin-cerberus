<?php
// Error reporting disabled, uncomment for debugging
//error_reporting(E_ALL);
//ini_set('display_errors', 1);

Configure::set('cerberus.ticket.color.open', '#FFFFFF');
Configure::set('cerberus.ticket.color.waiting', '#FFDFDF');
Configure::set('cerberus.ticket.color.closed', '#DDFFDD');
Configure::set('cerberus.ticket.color.deleted', '#EAEAEA');

Configure::set('cerberus.custom.fieldset.name.org',  'blesta');
Configure::set('cerberus.custom.field.name.org.id',  'id');
Configure::set('cerberus.custom.field.name.org.url', 'url');

// TODO FIXME: update to correct naming and format
Configure::set('cerberus.tktCustomFieldName.client_url', 'client_url');
Configure::set('cerberus.tktCustomFieldName.service_url', 'service_url');

Configure::set('cerberus.message_date_format', 'F jS, Y \a\t h:i A');

// Quoted lines (starting with > or &gt;) in ticket messages are collapsed behind
// a button when this many or more are grouped together. 0 disables collapsing.
Configure::set('cerberus.quote.collapse.min_lines', 3);
