<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerEco\Zed\PunchoutGateway\Communication\Form;

use Exception;
use Generated\Shared\Transfer\PunchoutConnectionCriteriaTransfer;
use Generated\Shared\Transfer\PunchoutConnectionTransfer;
use Generated\Shared\Transfer\PunchoutOciConfigurationTransfer;
use Spryker\Zed\Kernel\Communication\Form\AbstractType;
use SprykerEco\Shared\PunchoutGateway\PunchoutGatewayConfig;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Constraints\Url;

/**
 * @method \SprykerEco\Zed\PunchoutGateway\Persistence\PunchoutGatewayRepositoryInterface getRepository()
 * @method \SprykerEco\Zed\PunchoutGateway\Communication\PunchoutGatewayCommunicationFactory getFactory()
 * @method \SprykerEco\Zed\PunchoutGateway\PunchoutGatewayConfig getConfig()
 * @method \SprykerEco\Zed\PunchoutGateway\Business\PunchoutGatewayFacadeInterface getFacade()
 */
class PunchoutConnectionFormType extends AbstractType
{
    public const string OPTION_STORE_CHOICES = 'store_choices';

    public const string OPTION_PROCESSOR_PLUGINS_CHOICES = 'processor_plugins_choices';

    public const string OPTION_PROCESSOR_PLUGINS_TYPE_MAP = 'processor_plugins_type_map';

    public const string OPTION_PROTOCOL_TYPE_CHOICES = 'protocol_type_choices';

    public const string OPTION_ID_PUNCHOUT_CONNECTION = 'id_punchout_connection';

    protected const string FIELD_NAME = PunchoutConnectionTransfer::NAME;

    protected const string FIELD_REQUEST_URL = PunchoutConnectionTransfer::REQUEST_URL;

    protected const string FIELD_ID_STORE = PunchoutConnectionTransfer::ID_STORE;

    protected const string FIELD_PROTOCOL_TYPE = PunchoutConnectionTransfer::PROTOCOL_TYPE;

    protected const string FIELD_IS_ACTIVE = PunchoutConnectionTransfer::IS_ACTIVE;

    protected const string FIELD_ALLOW_IFRAME = PunchoutConnectionTransfer::ALLOW_IFRAME;

    protected const string FIELD_PROCESSOR_PLUGIN_CLASS = PunchoutConnectionTransfer::PROCESSOR_PLUGIN_CLASS;

    public const string FIELD_CXML_CONFIGURATION = PunchoutConnectionTransfer::CXML_CONFIGURATION;

    public const string FIELD_OCI_CONFIGURATION = PunchoutConnectionTransfer::OCI_CONFIGURATION;

    protected const string FIELD_IS_API = PunchoutConnectionTransfer::IS_API;

    protected const string FIELD_FRONTEND_START_URL = PunchoutConnectionTransfer::FRONTEND_START_URL;

    protected const string FIELD_OCI_FORM_METHOD = PunchoutOciConfigurationTransfer::FORM_METHOD;

    protected const string VALIDATION_GROUP_STOREFRONT_API = 'storefront_api';

    protected const string PROTOCOL_HTTPS = 'https';

    /**
     * @param array<string, mixed> $options
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addNameField($builder)
            ->addIdStoreField($builder, $options)
            ->addProtocolTypeField($builder, $options)
            ->addIsApiField($builder)
            ->addFrontendStartUrlField($builder)
            ->addProcessorPluginClassField($builder, $options)
            ->addIsActiveField($builder)
            ->addAllowIframeField($builder);

        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) use ($options) {
            $this->addProtocolConfigurationFields($event, $options[PunchoutCxmlConfigurationFormType::OPTION_IS_CREATE], $options[static::OPTION_ID_PUNCHOUT_CONNECTION], $options);
        });

        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event) use ($options) {
            $this->addProtocolConfigurationFields($event, $options[PunchoutCxmlConfigurationFormType::OPTION_IS_CREATE], $options[static::OPTION_ID_PUNCHOUT_CONNECTION], $options);
        });

        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event): void {
            $this->replaceOciFormMethodForStorefrontApi($event);
        });

        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event) use ($options) {
            $this->validateOci($event, $options[static::OPTION_ID_PUNCHOUT_CONNECTION]);
            $this->validateProcessorPlugin($event);
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            static::OPTION_PROCESSOR_PLUGINS_CHOICES => [],
            static::OPTION_PROCESSOR_PLUGINS_TYPE_MAP => [],
            static::OPTION_STORE_CHOICES => [],
            static::OPTION_PROTOCOL_TYPE_CHOICES => [],
            PunchoutCxmlConfigurationFormType::OPTION_IS_CREATE => true,
            static::OPTION_ID_PUNCHOUT_CONNECTION => null,
            PunchoutCxmlConfigurationFormType::OPTION_CXML_FIELD_CHOICES => [],
            PunchoutCxmlConfigurationFormType::OPTION_SOURCE_SUGGESTIONS_URL => '',
            PunchoutCxmlConfigurationFormType::OPTION_SOURCE_FIELD_NAMES => [],
            PunchoutOciConfigurationFormType::OPTION_OCI_FIELD_CHOICES => [],
            'validation_groups' => function (FormInterface $form): array {
                return $this->getValidationGroups($form);
            },
        ]);
    }

    /**
     * @return array<string>
     */
    protected function getValidationGroups(FormInterface $form): array
    {
        if ($form->get(static::FIELD_IS_API)->getData() !== true) {
            return [Constraint::DEFAULT_GROUP];
        }

        return [Constraint::DEFAULT_GROUP, static::VALIDATION_GROUP_STOREFRONT_API];
    }

    protected function addIsApiField(FormBuilderInterface $builder): static
    {
        $builder->add(static::FIELD_IS_API, ChoiceType::class, [
            'label' => 'Channel',
            'required' => true,
            'expanded' => true,
            'multiple' => false,
            'choices' => [
                'Channel: Yves' => false,
                'Channel: Storefront API' => true,
            ],
            'empty_data' => '0',
        ]);

        return $this;
    }

    protected function addFrontendStartUrlField(FormBuilderInterface $builder): static
    {
        $builder->add(static::FIELD_FRONTEND_START_URL, TextType::class, [
            'label' => 'Frontend start URL',
            'required' => false,
            'help' => 'The URL of the frontend PunchOut page. Only https:// URLs are allowed.',
            'constraints' => [
                new NotBlank(groups: [static::VALIDATION_GROUP_STOREFRONT_API]),
                new Url(
                    message: 'Enter an absolute https:// URL.',
                    protocols: [static::PROTOCOL_HTTPS],
                    groups: [static::VALIDATION_GROUP_STOREFRONT_API],
                ),
            ],
        ]);

        return $this;
    }

    protected function replaceOciFormMethodForStorefrontApi(FormEvent $event): void
    {
        $data = $event->getData();

        if (!is_array($data) || !(bool)($data[static::FIELD_IS_API] ?? false)) {
            return;
        }

        if (!is_array($data[static::FIELD_OCI_CONFIGURATION] ?? null)) {
            return;
        }

        if (($data[static::FIELD_OCI_CONFIGURATION][static::FIELD_OCI_FORM_METHOD] ?? null) === PunchoutGatewayConfig::OCI_DEFAULT_FORM_METHOD) {
            return;
        }

        $data[static::FIELD_OCI_CONFIGURATION][static::FIELD_OCI_FORM_METHOD] = PunchoutGatewayConfig::OCI_DEFAULT_FORM_METHOD;
        $event->setData($data);
    }

    protected function addNameField(FormBuilderInterface $builder): static
    {
        $builder->add(static::FIELD_NAME, TextType::class, [
            'label' => 'Connection Name',
            'required' => true,
            'constraints' => [
                new NotBlank(),
                new Length(['max' => 255]),
            ],
        ]);

        return $this;
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function addIdStoreField(FormBuilderInterface $builder, array $options): static
    {
        $builder->add(static::FIELD_ID_STORE, ChoiceType::class, [
            'label' => 'Store',
            'required' => true,
            'choices' => $options[static::OPTION_STORE_CHOICES],
            'constraints' => [new NotBlank()],
        ]);

        return $this;
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function addProtocolTypeField(FormBuilderInterface $builder, array $options): static
    {
        $builder->add(static::FIELD_PROTOCOL_TYPE, ChoiceType::class, [
            'label' => 'Protocol Type',
            'required' => true,
            'choices' => $options[static::OPTION_PROTOCOL_TYPE_CHOICES],
            'constraints' => [new NotBlank()],
            'attr' => ['data-protocol-type-selector' => 'true'],
            'disabled' => $options['disabled'] ?? false,
        ]);

        return $this;
    }

    protected function addIsActiveField(FormBuilderInterface $builder): static
    {
        $builder->add(static::FIELD_IS_ACTIVE, CheckboxType::class, [
            'label' => 'Active',
            'required' => false,
        ]);

        return $this;
    }

    protected function addAllowIframeField(FormBuilderInterface $builder): static
    {
        $builder->add(static::FIELD_ALLOW_IFRAME, CheckboxType::class, [
            'label' => 'Allow iFrame',
            'required' => false,
        ]);

        return $this;
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function addProcessorPluginClassField(FormBuilderInterface $builder, array $options): static
    {
        $typeMap = $options[static::OPTION_PROCESSOR_PLUGINS_TYPE_MAP];

        $builder->add(static::FIELD_PROCESSOR_PLUGIN_CLASS, ChoiceType::class, [
            'label' => 'Processor Plugin Class',
            'required' => true,
            'choices' => $options[static::OPTION_PROCESSOR_PLUGINS_CHOICES],
            'choice_attr' => static function (string $fqcn) use ($typeMap): array {
                return ['data-protocol-type' => $typeMap[$fqcn] ?? ''];
            },
            'constraints' => [new NotBlank()],
        ]);

        return $this;
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function addProtocolConfigurationFields(FormEvent $event, bool $isCreate, ?int $excludeId = null, array $options = []): void
    {
        $data = $event->getData();
        $form = $event->getForm();

        $protocolType = null;

        if (is_array($data)) {
            $protocolType = $data[static::FIELD_PROTOCOL_TYPE] ?? null;
        }

        if (!$isCreate) {
            $form->remove(static::FIELD_PROTOCOL_TYPE);
            $form->add(static::FIELD_PROTOCOL_TYPE, TextType::class, [
                'label' => 'Protocol Type',
                'disabled' => true,
            ]);
        }

        if ($isCreate || $protocolType === PunchoutGatewayConfig::PROTOCOL_TYPE_CXML) {
            $isCxml = $protocolType === PunchoutGatewayConfig::PROTOCOL_TYPE_CXML;

            $form->add(static::FIELD_CXML_CONFIGURATION, PunchoutCxmlConfigurationFormType::class, [
                'label' => false,
                'required' => false,
                PunchoutCxmlConfigurationFormType::OPTION_IS_CREATE => $isCreate,
                PunchoutCxmlConfigurationFormType::OPTION_IS_CXML => $isCxml,
                PunchoutCxmlConfigurationFormType::OPTION_ID_PUNCHOUT_CONNECTION => $excludeId,
                PunchoutCxmlConfigurationFormType::OPTION_CXML_FIELD_CHOICES => $options[PunchoutCxmlConfigurationFormType::OPTION_CXML_FIELD_CHOICES] ?? [],
                PunchoutCxmlConfigurationFormType::OPTION_SOURCE_SUGGESTIONS_URL => $options[PunchoutCxmlConfigurationFormType::OPTION_SOURCE_SUGGESTIONS_URL] ?? '',
                PunchoutCxmlConfigurationFormType::OPTION_SOURCE_FIELD_NAMES => $options[PunchoutCxmlConfigurationFormType::OPTION_SOURCE_FIELD_NAMES] ?? [],
            ]);
        }

        if ($isCreate || $protocolType === PunchoutGatewayConfig::PROTOCOL_TYPE_OCI) {
            $this->addRequestUrlField($form, $protocolType === PunchoutGatewayConfig::PROTOCOL_TYPE_OCI);

            $form->add(static::FIELD_OCI_CONFIGURATION, PunchoutOciConfigurationFormType::class, [
                'label' => false,
                'required' => false,
                PunchoutOciConfigurationFormType::OPTION_IS_CREATE => $isCreate,
                PunchoutOciConfigurationFormType::OPTION_OCI_FIELD_CHOICES => $options[PunchoutOciConfigurationFormType::OPTION_OCI_FIELD_CHOICES] ?? [],
                PunchoutOciConfigurationFormType::OPTION_SOURCE_SUGGESTIONS_URL => $options[PunchoutCxmlConfigurationFormType::OPTION_SOURCE_SUGGESTIONS_URL] ?? '',
                PunchoutOciConfigurationFormType::OPTION_SOURCE_FIELD_NAMES => $options[PunchoutCxmlConfigurationFormType::OPTION_SOURCE_FIELD_NAMES] ?? [],
            ]);
        }
    }

    protected function validateProcessorPlugin(FormEvent $event): void
    {
        $form = $event->getForm();

        $type = $form->get(static::FIELD_PROTOCOL_TYPE)->getData();
        $pluginClass = $form->get(static::FIELD_PROCESSOR_PLUGIN_CLASS)->getData();

        if (!$type || !$pluginClass) {
            return;
        }

        try {
            /** @var \SprykerEco\Zed\PunchoutGateway\Dependency\Plugin\PunchoutProcessorPluginInterface $plugin */
            $plugin = new $pluginClass();

            if ($type !== $plugin->getType()) {
                $form->get(static::FIELD_PROCESSOR_PLUGIN_CLASS)
                    ->addError(new FormError('Processor plugin %pluginName is not compatible with the current protocol type.', null, ['%pluginName' => $pluginClass]));
            }
        } catch (Exception $e) {
            $form->get(static::FIELD_PROCESSOR_PLUGIN_CLASS)
                ->addError(new FormError('Cannot validate processor plugin %pluginName', null, ['%pluginName' => $pluginClass]));
        }
    }

    protected function validateOci(FormEvent $event, ?int $excludeId): void
    {
        $form = $event->getForm();

        if ($form->get(static::FIELD_PROTOCOL_TYPE)->getData() !== PunchoutGatewayConfig::PROTOCOL_TYPE_OCI) {
            return;
        }

        $requestUrl = $form->get(static::FIELD_REQUEST_URL)->getData();

        if (!$requestUrl) {
            return;
        }

        $requestUrl = PunchoutGatewayConfig::OCI_URL_PREFIX . $requestUrl;

        $punchoutConnectionCriteriaTransfer = (new PunchoutConnectionCriteriaTransfer())
            ->setRequestUrl($requestUrl);

        if ($excludeId) {
            $punchoutConnectionCriteriaTransfer->addNotIdConnection($excludeId);
        }

        $connectionTransfers = $this->getRepository()->getPunchoutConnectionCollection($punchoutConnectionCriteriaTransfer);

        if ($connectionTransfers->getPunchoutConnections()->count() === 0) {
            return;
        }

        $form->get(static::FIELD_REQUEST_URL)
            ->addError(new FormError('An OCI connection with this Request URL already exists.'));
    }

    protected function addRequestUrlField(FormInterface $form, bool $isOCI): void
    {
        $options = [
            new Regex([
                'pattern' => '~^' . PunchoutGatewayConfig::OCI_URL_SLUG . '$~',
                'message' => 'Only `_`, `-`, letters and numbers are allowed.',
            ]),
        ];

        if ($isOCI) {
            $options[] = new NotBlank();
        }

        $form->add(static::FIELD_REQUEST_URL, TextType::class, [
            'label' => 'Request URL',
            'required' => $isOCI,
            'constraints' => $options,
            'help' => 'This is a suffix to the request url.',
        ]);
    }
}
