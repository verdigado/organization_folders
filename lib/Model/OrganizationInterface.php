<?php

declare(strict_types=1);

namespace OCA\OrganizationFolders\Model;

use OCA\OrganizationFolders\Interface\TableSerializable;

use OCP\IL10N;

interface OrganizationInterface extends \JsonSerializable, TableSerializable {
	public function getProviderId(): string;

	public function getId(): int;

	public function getFriendlyName(): string;

	public function getMembersGroup(): string;

	public function getParentOrganizationId(): ?int;

	public function getMembershipImpliesParentMembership(): bool;

	/**
	 * @param IL10N $l10n
	 * @param array $params
	 * @return array{"Id": int, "Friendly Name": string, "Members Group": string, "Parent Organization Id": int}
	 */
	public function tableSerialize(IL10N $l10n, ?array $params = null): array;
}