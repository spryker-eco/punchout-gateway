<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Service\PunchoutGateway;

use CXml\Model\CXml;
use CXml\Model\Response\PunchOutSetupResponse;
use CXml\Model\Status;
use Generated\Shared\Transfer\PunchoutFormDataTransfer;
use Generated\Shared\Transfer\PunchoutSetupResponseTransfer;
use Generated\Shared\Transfer\QuoteTransfer;

interface PunchoutGatewayServiceInterface
{
    /**
     * Specification:
     * - Serializes the `CXml` object to a cXML XML string.
     *
     * @api
     */
    public function encodeCxml(CXml $cxml): string;

    /**
     * Specification:
     * - Deserializes the cXML XML string to a `CXml` object.
     *
     * @api
     */
    public function decodeCxml(string $xml): CXml;

    /**
     * Specification:
     * - Creates a `CXml` object with the `PunchOutSetupResponse` as the payload.
     *
     * @api
     */
    public function buildCxmlPayload(PunchOutSetupResponse $payload): CXml;

    /**
     * Specification:
     * - Creates a `CXml` object with the `Status` as the response status.
     *
     * @api
     */
    public function buildCxmlStatus(Status $status): CXml;

    /**
     * Specification:
     * - Builds the cXML `PunchOutOrderMessage` XML string from the quote items and the field mappings of the connection.
     * - Uses the identities of `QuoteTransfer.punchoutSession.punchoutData.cxmlSetupRequest`, with `From` and `To` swapped.
     * - Returns an empty string when the quote has no PunchOut session, no items or no cXML setup request.
     *
     * @api
     */
    public function buildCxmlPunchoutOrderMessage(QuoteTransfer $quoteTransfer): string;

    /**
     * Specification:
     * - Returns the source field paths of all registered field mapper plugins.
     * - Each path is dot-separated and starts with the plugin key, for example `item.sku` or `quote.customer.email`.
     *
     * @api
     *
     * @return array<string>
     */
    public function getSourceFieldSuggestions(): array;

    /**
     * Specification:
     * - Returns the keys of all registered field mapper plugins, for example `item` and `quote`.
     *
     * @api
     *
     * @return array<string>
     */
    public function getSourceFieldSuggestionNames(): array;

    /**
     * Specification:
     * - Returns the cXML field keys that a connection can map.
     *
     * @api
     *
     * @return array<string>
     */
    public function getSupportedCxmlFields(): array;

    /**
     * Specification:
     * - Returns the OCI field keys that a connection can map.
     *
     * @api
     *
     * @return array<string>
     */
    public function getSupportedOciFields(): array;

    /**
     * Specification:
     * - Builds the OCI form data from the quote items and the field mappings of the connection.
     * - Sets `formTarget` from the OCI login field `~TARGET`.
     * - Returns `null` when the quote has no PunchOut session, no browser form post URL or no OCI login request.
     *
     * @api
     */
    public function mapOciFormData(QuoteTransfer $quoteTransfer): ?PunchoutFormDataTransfer;

    /**
     * Specification:
     * - Builds the cXML transfer-back form data from the quote.
     * - Sets the action URL to `QuoteTransfer.punchoutSession.browserFormPostUrl`.
     * - Sets the `cxml-urlencoded` field to the cXML `PunchOutOrderMessage` of the quote.
     * - Returns `null` when the quote has no browser form post URL or the `PunchOutOrderMessage` is empty.
     *
     * @api
     */
    public function mapCxmlFormData(QuoteTransfer $quoteTransfer): ?PunchoutFormDataTransfer;

    /**
     * Specification:
     * - Builds the cXML `PunchOutSetupResponse` XML string from the transfer.
     * - Builds a success document with `StartPage` = `PunchoutSetupResponseTransfer.startPageUrl` when `isSuccess` is `true`.
     * - Builds a status document with `statusCode`, `statusText` and `errorMessage` when `isSuccess` is `false`.
     *
     * @api
     */
    public function buildCxmlSetupResponseXml(PunchoutSetupResponseTransfer $punchoutSetupResponseTransfer): string;
}
