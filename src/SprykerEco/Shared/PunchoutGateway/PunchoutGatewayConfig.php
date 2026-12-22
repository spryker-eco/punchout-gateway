<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Shared\PunchoutGateway;

use Symfony\Component\HttpFoundation\Response;

interface PunchoutGatewayConfig
{
    public const string PROTOCOL_TYPE_CXML = 'cxml';

    public const string PROTOCOL_TYPE_OCI = 'oci';

    public const string CXML_SETUP_PREFIX = '/punchout-cxml-setup';

    public const string DEFAULT_QUOTE_NAME = 'PunchOut';

    public const string OPERATION_EDIT = 'edit';

    public const string OPERATION_CREATE = 'create';

    public const string OPERATION_INSPECT = 'inspect';

    public const string OCI_HOOK_URL_FIELD = 'HOOK_URL';

    public const string ERROR_QUOTE_WAS_NOT_CREATED = 'Failed to create a cart for the PunchOut session.';

    public const string ERROR_CUSTOMER_NOT_RESOLVED = 'Customer of the PunchOut session was not found.';

    public const string ERROR_CUSTOMER_ID_IS_NULL = 'The PunchOut credential has no customer ID.';

    public const string ERROR_SESSION_CUSTOMER_ID_IS_NULL = 'The PunchOut session has no customer ID.';

    public const string ERROR_VALIDATION_FAILED = 'Invalid cXML setup request call.';

    public const string ERROR_UNSUPPORTED_OPERATION = 'Not supported cXML operation was requested.';

    public const string ERROR_AUTHENTICATION_FAILED = 'PunchOut authentication failed.';

    public const string ERROR_SESSION_NOT_FOUND = 'Valid PunchOut session was not found.';

    public const string ERROR_QUOTE_NOT_FOUND_FOR_SESSION = 'Quote was not found for this PunchOut session.';

    public const string ERROR_MISSING_CXML_SETUP_REQUEST = 'PunchoutSession must carry punchoutData.cxmlSetupRequest to build PunchOutOrderMessage.';

    public const string ERROR_OCI_FORM_DATA_INVALID = 'OCI login form data is missing or wrong.';

    public const string ERROR_FORM_PLUGIN_NOT_FOUND = 'Cart transfer-back form builder failed to find a plugin for the quote.';

    public const string ERROR_FIELD_MAPPING_MISSING_DOT_SEPARATOR = 'Field mapping expression "%s" is missing a dot separator.';

    public const string ERROR_FIELD_MAPPER_PLUGIN_NOT_REGISTERED = 'Field mapper plugin "%s" is not registered.';

    public const string ERROR_CONNECTION_NOT_FOUND = 'No active PunchOut connection was found.';

    public const string ERROR_CONNECTION_WRONG_METHOD = 'OCI login request HTTP method is wrong.';

    public const string ERROR_SESSION_CREATION_FAILED = 'PunchOut session creation failed.';

    public const string ERROR_CONNECTION_CHANNEL_MISMATCH = 'The isApi flag of the PunchOut connection does not match the request channel.';

    public const string ERROR_FRONTEND_START_URL_MISSING = 'The Storefront API PunchOut connection has no frontend start URL.';

    public const string ERROR_START_URL_INVALID = 'After the processor plugin, the start URL does not point to the frontend start URL, or the PunchOut session has no token.';

    public const string DEFAULT_CXML_CREDENTIAL_DOMAIN = 'DUNS';

    public const string DEFAULT_CXML_LANGUAGE = 'en-US';

    public const string DEFAULT_CXML_SENDER_USER_AGENT = 'Spryker cXML';

    public const string DEFAULT_CXML_SHIPPING_DESCRIPTION = 'Shipping';

    public const string DEFAULT_CXML_TAX_DESCRIPTION = 'Tax';

    public const string DEFAULT_UNIT_OF_MEASURE = 'EA';

    public const string CXML_FORM_FIELD_NAME = 'cxml-urlencoded';

    public const string FORM_DATA_FIELD_TARGET = '~TARGET';

    public const string SESSION_KEY_PUNCHOUT_CSP_FRAGMENT = 'punchout_csp_fragment';

    public const string CXML_SESSION_START_URL = '/punchout-cxml-start?session=%s';

    public const string OCI_URL_PREFIX = '/punchout-gateway/oci/';

    public const string OCI_URL_SLUG = '[a-zA-Z0-9_-]+';

    public const string OCI_DEFAULT_USERNAME_FIELD = 'USERNAME';

    public const string OCI_DEFAULT_PASSWORD_FIELD = 'PASSWORD';

    public const string OCI_DEFAULT_FORM_METHOD = 'POST';

    public const int HTTP_ERROR_CODE_UNAUTHORIZED = Response::HTTP_UNAUTHORIZED;

    /**
     * @uses \Spryker\Shared\Shipment\ShipmentConfig::SHIPMENT_EXPENSE_TYPE
     */
    public const string SHIPMENT_EXPENSE_TYPE = 'SHIPMENT_EXPENSE_TYPE';

    /**
     * @var array<string>
     */
    public const array EXTRINSIC_DENY_LIST = [
        'User',
        'UniqueUsername',
        'UniqueName',
        'UserId',
        'UserEmail',
        'UserFullName',
        'UserPrintableName',
        'FirstName',
        'LastName',
        'PhoneNumber',
        'UserPhoneNumber',
    ];

    public const string EXTRINSIC_PREFIX = 'cXML.Message.PunchOutOrderMessage.ItemIn.ItemDetail.Extrinsic.';

    public const string CONFIGURATION_KEY_SENDER_SHARED_SECRET = 'senderSharedSecret';

    public const string CONFIGURATION_KEY_FORM_METHOD = 'formMethod';

    public const string CONFIGURATION_KEY_USERNAME_FIELD = 'usernameField';

    public const string CONFIGURATION_KEY_PASSWORD_FIELD = 'passwordField';

    public const string CONFIGURATION_KEY_ENABLE_LOGGING = 'integrations:punchout:logging:enable_logging';

    public const string CONFIGURATION_KEY_CXML_SESSION_START_URL_VALIDITY_IN_SECONDS = 'integrations:punchout:session:start_url_validity_in_seconds';

    public const string CONFIGURATION_KEY_CXML_SESSION_TOKEN_LENGTH = 'integrations:punchout:session:token_length';

    public const string CONFIGURATION_KEY_IS_API = 'isApi';

    public const string CONFIGURATION_KEY_FRONTEND_START_URL = 'frontendStartUrl';

    public const string GRANT_TYPE_PUNCHOUT_SESSION = 'punchout_session';

    /**
     * @uses \Spryker\Zed\OauthCompanyUser\OauthCompanyUserConfig::GRANT_TYPE_ID_COMPANY_USER
     */
    public const string GRANT_TYPE_ID_COMPANY_USER = 'idCompanyUser';

    /**
     * @uses \Spryker\Glue\GlueStorefrontApiApplication\Plugin\GlueApplication\ApplicationIdentifierRequestBuilderPlugin::GLUE_STOREFRONT_API_APPLICATION
     */
    public const string GLUE_STOREFRONT_API_APPLICATION = 'GLUE_STOREFRONT_API_APPLICATION';

    public const string FRONTEND_START_URL_SESSION_PARAMETER = 'session';

    public const int SESSION_TOKEN_LOG_PREFIX_LENGTH = 6;

    public const string LOG_CONTEXT_PROCESSOR_PLUGIN_CLASS = 'processorPluginClass';

    public const string LOG_CONTEXT_AFFECTED_ROWS = 'affectedRows';

    public const string OAUTH_USER_IDENTIFIER_KEY_ID_PUNCHOUT_SESSION = 'id_punchout_session';

    public const string OAUTH_USER_IDENTIFIER_KEY_PUNCHOUT_EXPIRES_AT = 'punchout_expires_at';

    public const string DIRECTIVE_FRAME_ANCESTORS = 'frame-ancestors';

    public const string CONFIGURATION_KEY_MAPPING = 'mapping';
}
