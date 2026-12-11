<?php

declare(strict_types=1);

namespace OCA\OrganizationFolders\Controller;

use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;

use OCA\OrganizationFolders\Service\AuthorizationService;
use OCA\OrganizationFolders\OrganizationProvider\OrganizationProviderManager;

class OrganizationController extends BaseController {
	use Errors;

	public function __construct(
		AuthorizationService $authorizationService,
		private OrganizationProviderManager $oganizationProviderManager,
	) {
		parent::__construct($authorizationService);
	}

	#[NoAdminRequired]
	public function getOrganizationProviders(): JSONResponse {
		return $this->handleErrors(function () {
            $result = [];

            $organizationProviders = $this->oganizationProviderManager->getOrganizationProviders();

            foreach($organizationProviders as $organizationProvider) {
                $result[] = [
                    "id" => $organizationProvider->getId(),
                    "friendlyName" => $organizationProvider->getFriendlyName(),
                ];
            }

            return $result;
		});
	}

	/**
	 * @deprecated for non-admins. This information should only available to managers in the context of a specific organizationFolder/Resource
	 */
	#[NoAdminRequired]
	public function getOrganization(string $organizationProviderId, int $organizationId): JSONResponse {
		return $this->handleErrors(function () use ($organizationProviderId, $organizationId) {
			$organizationProvider = $this->oganizationProviderManager->getOrganizationProvider($organizationProviderId);

			return $organizationProvider->getOrganization($organizationId);
		});
	}

	/**
	 * @deprecated for non-admins. This information should only available to managers in the context of a specific organizationFolder/Resource
	 */
	#[NoAdminRequired]
	public function getTopLevelOrganizations(string $organizationProviderId): JSONResponse {
		return $this->handleErrors(function () use ($organizationProviderId) {
			$organizationProvider = $this->oganizationProviderManager->getOrganizationProvider($organizationProviderId);

			return $organizationProvider->getSubOrganizations();
		});
	}

	/**
	 * @deprecated for non-admins. This information should only available to managers in the context of a specific organizationFolder/Resource
	 */
	#[NoAdminRequired]
	public function getSubOrganizations(string $organizationProviderId, int $parentOrganizationId): JSONResponse {
		return $this->handleErrors(function () use ($organizationProviderId, $parentOrganizationId) {
			$organizationProvider = $this->oganizationProviderManager->getOrganizationProvider($organizationProviderId);

			return $organizationProvider->getSubOrganizations($parentOrganizationId);
		});
	}

	/**
	 * @deprecated for non-admins. This information should only available to managers in the context of a specific organizationFolder/Resource
	 */
	#[NoAdminRequired]
	public function getRoles(string $organizationProviderId, int $organizationId): JSONResponse {
		return $this->handleErrors(function () use ($organizationProviderId, $organizationId) {
			$organizationProvider = $this->oganizationProviderManager->getOrganizationProvider($organizationProviderId);

			return $organizationProvider->getRolesOfOrganization($organizationId);
		});
	}
}