<?php

declare(strict_types=1);

namespace OCA\OrganizationFolders\Model;

use OCP\IL10N;

class OrganizationRole implements OrganizationRoleInterface {
	public function __construct(
		protected readonly string $providerId,
		protected readonly string $id,
		protected readonly int $organizationId,
		protected readonly string $friendlyName,
		protected readonly string $membersGroup,
		protected readonly ?OrganizationRoleCategoryInterface $category = null,
	) {
	}

	public function getProviderId(): string {
		return $this->providerId;
	}

	public function getId(): string {
		return $this->id;
	}

	public function getOrganizationId(): int {
		return $this->organizationId;
	}

	public function getFriendlyName(): string {
		return $this->friendlyName;
	}

	public function getMembersGroup(): string {
		return $this->membersGroup;
	}

	public function getCategory(): OrganizationRoleCategoryInterface {
		return $this->category;
	}

	public function jsonSerialize(): array {
		return [
			'id' => $this->id,
			'organizationId' => $this->organizationId,
			'friendlyName' => $this->friendlyName,
			'membersGroup' => $this->membersGroup,
			'category' => $this->category,
		];
	}

	public function tableSerialize(IL10N $l10n, ?array $params = null): array {
		return [
			'Id' => $this->id,
			'Name' => $this->friendlyName,
			'Organization Id' => $this->organizationId,
			'Members Group' => $this->membersGroup,
			'Category' => $this->category?->getFriendlyName() ?? "",
		];
	}
}