<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Zed\PunchoutGateway\Persistence\Mapper;

use Generated\Shared\Transfer\PunchoutConnectionTransfer;
use Generated\Shared\Transfer\PunchoutCxmlConfigurationTransfer;
use Generated\Shared\Transfer\PunchoutOciConfigurationTransfer;
use Orm\Zed\PunchoutGateway\Persistence\SpyPunchoutConnection;
use Spryker\Service\UtilEncoding\UtilEncodingServiceInterface;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;

class PunchoutConnectionMapper
{
    public function __construct(protected UtilEncodingServiceInterface $utilEncodingService)
    {
    }

    public function mapPunchoutConnectionEntityToTransfer(
        ?SpyPunchoutConnection $punchoutConnectionEntity,
        PunchoutConnectionTransfer $punchoutConnectionTransfer,
    ): ?PunchoutConnectionTransfer {
        if (!$punchoutConnectionEntity) {
            return null;
        }

        $punchoutConnectionTransfer->fromArray($punchoutConnectionEntity->toArray(), true);
        $punchoutConnectionTransfer->setIdStore($punchoutConnectionEntity->getFkStore());
        $punchoutConnectionTransfer->setStoreName($punchoutConnectionEntity->getSpyStore()->getName());

        $protocolConfiguration = $this->decodeProtocolConfiguration(
            $punchoutConnectionEntity->getConfiguration(),
        );

        if ($punchoutConnectionEntity->getProtocolType() === PunchoutGatewayConfig::PROTOCOL_TYPE_CXML) {
            $punchoutConnectionTransfer->setCxmlConfiguration(
                $this->mapCxmlConfiguration($protocolConfiguration, $punchoutConnectionEntity),
            );
        }

        if ($punchoutConnectionEntity->getProtocolType() === PunchoutGatewayConfig::PROTOCOL_TYPE_OCI) {
            $punchoutConnectionTransfer->setOciConfiguration(
                $this->mapOciConfiguration($protocolConfiguration),
            );
        }

        $punchoutConnectionTransfer->setMappings($protocolConfiguration[PunchoutGatewayConfig::CONFIGURATION_KEY_MAPPING] ?? []);
        $punchoutConnectionTransfer->setIsApi((bool)($protocolConfiguration[PunchoutGatewayConfig::CONFIGURATION_KEY_IS_API] ?? false));
        $punchoutConnectionTransfer->setFrontendStartUrl($protocolConfiguration[PunchoutGatewayConfig::CONFIGURATION_KEY_FRONTEND_START_URL] ?? null);

        return $punchoutConnectionTransfer;
    }

    /**
     * @param array<string, mixed> $protocolConfiguration
     */
    protected function mapCxmlConfiguration(
        array $protocolConfiguration,
        SpyPunchoutConnection $punchoutConnectionEntity,
    ): PunchoutCxmlConfigurationTransfer {
        $cxmlConfigurationTransfer = new PunchoutCxmlConfigurationTransfer();

        $cxmlConfigurationTransfer->setSenderIdentity($punchoutConnectionEntity->getSenderIdentity());
        $cxmlConfigurationTransfer->setSenderSharedSecret($protocolConfiguration[PunchoutGatewayConfig::CONFIGURATION_KEY_SENDER_SHARED_SECRET] ?? null);

        return $cxmlConfigurationTransfer;
    }

    /**
     * @param array<string, mixed> $protocolConfiguration
     */
    protected function mapOciConfiguration(array $protocolConfiguration): PunchoutOciConfigurationTransfer
    {
        $ociConfigurationTransfer = new PunchoutOciConfigurationTransfer();
        $ociConfigurationTransfer->setFormMethod($protocolConfiguration[PunchoutGatewayConfig::CONFIGURATION_KEY_FORM_METHOD] ?? null);
        $ociConfigurationTransfer->setUsernameField($protocolConfiguration[PunchoutGatewayConfig::CONFIGURATION_KEY_USERNAME_FIELD] ?? null);
        $ociConfigurationTransfer->setPasswordField($protocolConfiguration[PunchoutGatewayConfig::CONFIGURATION_KEY_PASSWORD_FIELD] ?? null);

        return $ociConfigurationTransfer;
    }

    public function mapPunchoutConnectionTransferToEntity(
        PunchoutConnectionTransfer $punchoutConnectionTransfer,
        SpyPunchoutConnection $punchoutConnectionEntity,
    ): SpyPunchoutConnection {
        $punchoutConnectionEntity->setFkStore($punchoutConnectionTransfer->getIdStoreOrFail());
        $punchoutConnectionEntity->setName($punchoutConnectionTransfer->getNameOrFail());
        $punchoutConnectionEntity->setProtocolType($punchoutConnectionTransfer->getProtocolTypeOrFail());
        $punchoutConnectionEntity->setIsActive((bool)$punchoutConnectionTransfer->getIsActive());
        $punchoutConnectionEntity->setAllowIframe((bool)$punchoutConnectionTransfer->getAllowIframe());
        $punchoutConnectionEntity->setRequestUrl($punchoutConnectionTransfer->getRequestUrl());
        $punchoutConnectionEntity->setProcessorPluginClass($punchoutConnectionTransfer->getProcessorPluginClass());

        $configuration = $this->utilEncodingService->decodeJson($punchoutConnectionEntity->getConfiguration(), true);

        $mapping = $punchoutConnectionTransfer->getMappings();

        $configuration[PunchoutGatewayConfig::CONFIGURATION_KEY_MAPPING] = $mapping;

        $configuration = $this->applyChannelConfiguration($punchoutConnectionTransfer, $configuration);

        if ($punchoutConnectionTransfer->getProtocolType() === PunchoutGatewayConfig::PROTOCOL_TYPE_CXML) {
            $configuration = $this->applyCxmlConfiguration($punchoutConnectionTransfer, $punchoutConnectionEntity, $configuration);
        }

        if ($punchoutConnectionTransfer->getProtocolType() === PunchoutGatewayConfig::PROTOCOL_TYPE_OCI) {
            $configuration = $this->applyOciConfiguration($punchoutConnectionTransfer, $punchoutConnectionEntity, $configuration);
        }

        $punchoutConnectionEntity->setConfiguration(
            $this->utilEncodingService->encodeJson($configuration) ?? '{}',
        );

        return $punchoutConnectionEntity;
    }

    /**
     * @param array<string, mixed> $configuration
     *
     * @return array<string, mixed>
     */
    protected function applyChannelConfiguration(PunchoutConnectionTransfer $punchoutConnectionTransfer, array $configuration): array
    {
        $isApi = $punchoutConnectionTransfer->getIsApi();

        if ($isApi === null) {
            return $configuration;
        }

        $configuration[PunchoutGatewayConfig::CONFIGURATION_KEY_IS_API] = $isApi;
        unset($configuration[PunchoutGatewayConfig::CONFIGURATION_KEY_FRONTEND_START_URL]);

        if (!$isApi) {
            return $configuration;
        }

        $configuration[PunchoutGatewayConfig::CONFIGURATION_KEY_FRONTEND_START_URL] = $punchoutConnectionTransfer->getFrontendStartUrl();

        return $configuration;
    }

    /**
     * @param array<string, mixed> $configuration
     *
     * @return array<string, mixed>
     */
    protected function applyCxmlConfiguration(
        PunchoutConnectionTransfer $punchoutConnectionTransfer,
        SpyPunchoutConnection $punchoutConnectionEntity,
        array $configuration,
    ): array {
        $cxmlConfiguration = $punchoutConnectionTransfer->getCxmlConfiguration();

        if ($cxmlConfiguration === null) {
            return $configuration;
        }

        $punchoutConnectionEntity->setSenderIdentity($cxmlConfiguration->getSenderIdentity());

        if ($cxmlConfiguration->getSenderSharedSecret() !== null) {
            $configuration[PunchoutGatewayConfig::CONFIGURATION_KEY_SENDER_SHARED_SECRET] = password_hash(
                $cxmlConfiguration->getSenderSharedSecret(),
                PASSWORD_DEFAULT,
            );
        }

        return $configuration;
    }

    /**
     * @param array<string, mixed> $configuration
     *
     * @return array<string, mixed>
     */
    protected function applyOciConfiguration(
        PunchoutConnectionTransfer $punchoutConnectionTransfer,
        SpyPunchoutConnection $punchoutConnectionEntity,
        array $configuration,
    ): array {
        $ociConfiguration = $punchoutConnectionTransfer->getOciConfiguration();

        if ($ociConfiguration === null) {
            return $configuration;
        }

        if ($ociConfiguration->getFormMethod() !== null) {
            $configuration[PunchoutGatewayConfig::CONFIGURATION_KEY_FORM_METHOD] = $ociConfiguration->getFormMethod();
        }

        if ($ociConfiguration->getUsernameField() !== null) {
            $configuration[PunchoutGatewayConfig::CONFIGURATION_KEY_USERNAME_FIELD] = $ociConfiguration->getUsernameField();
        }

        if ($ociConfiguration->getPasswordField() !== null) {
            $configuration[PunchoutGatewayConfig::CONFIGURATION_KEY_PASSWORD_FIELD] = $ociConfiguration->getPasswordField();
        }

        return $configuration;
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeProtocolConfiguration(?string $protocolConfiguration): array
    {
        if ($protocolConfiguration === null || $protocolConfiguration === '') {
            return [];
        }

        return $this->utilEncodingService->decodeJson($protocolConfiguration, true) ?: [];
    }
}
