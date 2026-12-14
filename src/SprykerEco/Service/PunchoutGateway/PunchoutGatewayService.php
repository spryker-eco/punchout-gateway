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
use Spryker\Service\Kernel\AbstractService;

/**
 * {@inheritDoc}
 *
 * @api
 *
 * @method \SprykerEco\Service\PunchoutGateway\PunchoutGatewayServiceFactory getFactory()
 */
class PunchoutGatewayService extends AbstractService implements PunchoutGatewayServiceInterface
{
    /**
     * {@inheritDoc}
     */
    public function encodeCxml(CXml $cxml): string
    {
        return $this->getFactory()->createCxmlEncoder()->encodeCxml($cxml);
    }

    /**
     * {@inheritDoc}
     */
    public function decodeCxml(string $xml): CXml
    {
        return $this->getFactory()->createCxmlEncoder()->decodeCxml($xml);
    }

    /**
     * {@inheritDoc}
     */
    public function buildCxmlPayload(PunchOutSetupResponse $payload): CXml
    {
        return $this->getFactory()->createCxmlBuilder()->buildCxmlPayload($payload);
    }

    /**
     * {@inheritDoc}
     */
    public function buildCxmlStatus(Status $status): CXml
    {
        return $this->getFactory()->createCxmlBuilder()->buildCxmlStatus($status);
    }

    /**
     * {@inheritDoc}
     */
    public function buildCxmlPunchoutOrderMessage(QuoteTransfer $quoteTransfer): string
    {
        return $this->getFactory()
            ->createCxmlPunchoutOrderMessageMapper()
            ->mapQuoteToCxml($quoteTransfer);
    }

    /**
     * {@inheritDoc}
     */
    public function getSourceFieldSuggestions(): array
    {
        return $this->getFactory()->createFieldSuggestionCollector()->collect();
    }

    /**
     * {@inheritDoc}
     */
    public function getSourceFieldSuggestionNames(): array
    {
        return array_keys($this->getFactory()->getFieldMapperPlugins());
    }

    /**
     * {@inheritDoc}
     */
    public function getSupportedCxmlFields(): array
    {
        return $this->getFactory()->getConfig()->getSupportedCxmlFields();
    }

    /**
     * {@inheritDoc}
     */
    public function getSupportedOciFields(): array
    {
        return $this->getFactory()->getConfig()->getSupportedOciFields();
    }

    /**
     * {@inheritDoc}
     */
    public function mapOciFormData(QuoteTransfer $quoteTransfer): ?PunchoutFormDataTransfer
    {
        return $this->getFactory()->createOciFormDataMapper()->mapOciFormData($quoteTransfer);
    }

    /**
     * {@inheritDoc}
     */
    public function buildPunchoutFormData(QuoteTransfer $quoteTransfer): ?PunchoutFormDataTransfer
    {
        return $this->getFactory()->createPunchoutFormDataBuilder()->buildPunchoutFormData($quoteTransfer);
    }

    /**
     * {@inheritDoc}
     */
    public function buildCxmlSetupResponseXml(PunchoutSetupResponseTransfer $punchoutSetupResponseTransfer): string
    {
        return $this->getFactory()->createCxmlSetupResponseBuilder()->buildCxmlSetupResponseXml($punchoutSetupResponseTransfer);
    }
}
