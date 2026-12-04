<?php

interface MarketplaceProvider
{
	public function getMarketplaceKey(): string;
	public function getMarketplaceLabel(): string;
	public function isMarketplaceConfigured(): bool;
	public function getMarketplaceSettingsUrl(): string;
	public function syncMarketplaceOrders(?string $start = null, ?string $end = null): array;
	public function supportsMarketplaceQuestions(): bool;
	public function syncMarketplaceQuestions(?string $status = null): array;
	public function answerMarketplaceQuestion(string $questionId, string $text): array;
	public function fetchMarketplaceOrderDetail(string $orderNumber): ?array;
	public function getMarketplaceOrderLineUnitPrice(array $line): ?float;
	public function importMarketplaceOrder(string $orderNumber): array;
	public function cancelMarketplaceOrder(array $order, array $lines): array;
	public function countMarketplaceProductListings(): int;
	public function getMarketplaceProductListing(int $idProduct): ?array;
	public function getMarketplaceCatalogSearch(string $query): array;
	public function getMarketplaceCatalogLinkCondition(): ?string;
	public function findMarketplaceProductId(string $code): int;
	public function runMarketplaceProductAction(string $action, int $idProduct, array $arguments = []): array;
	public function syncMarketplaceStock(int $idProduct): ?array;
	public function renderMarketplaceProductPanelHtml(int $idProduct): string;
	public function renderMarketplaceSettingsHtml(array $vars): ?string;
	public function handleMarketplaceAdminPosts(string $adminToken): string;
}
