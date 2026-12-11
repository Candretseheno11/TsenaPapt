<?php

class ProductController
{
	public static function index(): void
	{
		if (!Flight::roleAccess()->authorize('products.view')) {
			return;
		}

		$filters = [
			'q' => trim((string) ($_GET['q'] ?? '')),
			'category_id' => (string) ($_GET['category_id'] ?? ''),
			'stock' => (string) ($_GET['stock'] ?? ''),
		];
		$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
		$page = $page === false ? 1 : max(1, $page);
		page('products/index', [
			'products' => ProductModel::search($filters, $page),
			'categories' => ProductModel::categories(),
			'filters' => $filters,
		], 'Produits');
	}

	public static function show($id): void
	{
		if (!Flight::roleAccess()->authorize('products.view')) {
			return;
		}

		$user = current_user();
		$product = $user !== null && $user['role'] === 'administrateur'
			? ProductModel::findForAdmin((int) $id)
			: ProductModel::findActive((int) $id);
		if ($product === null) {
			Flight::notFound();
			return;
		}

		page('products/show', ['product' => $product], $product['name']);
	}

	public static function newForm(): void
	{
		if (!Flight::roleAccess()->authorize('products.create')) {
			return;
		}

		self::form([], []);
	}

	public static function create(): void
	{
		if (!Flight::roleAccess()->authorize('products.create')) {
			return;
		}
		if (!form_begin()) {
			return;
		}

		$data = [
			'category_id' => (int) ($_POST['category_id'] ?? 0),
			'sku' => strtoupper(trim((string) ($_POST['sku'] ?? ''))),
			'name' => trim((string) ($_POST['name'] ?? '')),
			'description' => trim((string) ($_POST['description'] ?? '')),
			'unit_price' => filter_var($_POST['unit_price'] ?? null, FILTER_VALIDATE_INT),
			'stock_qty' => filter_var($_POST['stock_qty'] ?? null, FILTER_VALIDATE_INT),
			'min_stock' => filter_var($_POST['min_stock'] ?? null, FILTER_VALIDATE_INT),
		];
		$errors = [];
		$categoryIds = array_map(static fn(array $category): int => (int) $category['id'], ProductModel::categories());

		if (!in_array($data['category_id'], $categoryIds, true)) {
			$errors['category_id'] = 'Choisissez une catégorie valide.';
		}
		if (strlen($data['sku']) < 3 || strlen($data['sku']) > 30) {
			$errors['sku'] = 'La référence doit contenir entre 3 et 30 caractères.';
		}
		if (mb_strlen($data['name']) < 2 || mb_strlen($data['name']) > 120) {
			$errors['name'] = 'Le nom doit contenir entre 2 et 120 caractères.';
		}
		if ($data['unit_price'] === false || $data['unit_price'] < 0) {
			$errors['unit_price'] = 'Le prix doit être un nombre positif ou nul.';
		}
		if ($data['stock_qty'] === false || $data['stock_qty'] < 0) {
			$errors['stock_qty'] = 'Le stock doit être un nombre positif ou nul.';
		}
		if ($data['min_stock'] === false || $data['min_stock'] < 0) {
			$errors['min_stock'] = 'Le seuil de stock doit être un nombre positif ou nul.';
		}
		$data['description'] = $data['description'] === '' ? null : $data['description'];

		if ($errors) {
			self::form($data, $errors);
			return;
		}

		try {
			$productId = ProductModel::create($data);
		} catch (PDOException $exception) {
			$errorCode = $exception->errorInfo[1] ?? null;
			if ($exception->getCode() !== '23000' && $errorCode !== 19) {
				throw $exception;
			}
			self::form($data, ['sku' => 'Cette référence produit est déjà utilisée.']);
			return;
		}

		AuditLogModel::log(current_user()['id'] ?? null, 'CREATE', 'product', $productId, [
			'sku' => $data['sku'],
			'name' => $data['name'],
		]);
		flash('success', 'Le produit a été ajouté.');
		Flight::redirect('/products');
	}

	public static function delete($id): void
	{
		if (!Flight::roleAccess()->authorize('products.delete')) {
			return;
		}
		if (!form_begin()) {
			return;
		}

		$productId = (int) $id;
		$product = ProductModel::findForAdmin($productId);
		if ($product === null || !ProductModel::softDelete($productId)) {
			flash('error', 'Ce produit est introuvable ou déjà supprimé.');
			Flight::redirect('/products');
			return;
		}

		AuditLogModel::log(current_user()['id'] ?? null, 'DELETE', 'product', $productId, [
			'sku' => $product['sku'] ?? null,
			'name' => $product['name'] ?? null,
		]);
		flash('success', 'Le produit a été placé dans la corbeille.');
		Flight::redirect('/products');
	}

	public static function deletePermanently($id): void
	{
		if (!Flight::roleAccess()->authorize('products.delete_permanently')) {
			return;
		}
		if (!form_begin()) {
			return;
		}

		$productId = (int) $id;
		$product = ProductModel::findForAdmin($productId);
		try {
			if (!ProductModel::deletePermanently($productId)) {
				flash('error', 'Ce produit est introuvable ou déjà supprimé.');
				Flight::redirect('/products');
				return;
			}
		} catch (PDOException $exception) {
			$errorCode = $exception->errorInfo[1] ?? null;
			if ($exception->getCode() !== '23000' && $errorCode !== 19) {
				throw $exception;
			}
			flash('error', 'Ce produit figure dans des commandes et ne peut pas être supprimé définitivement.');
			Flight::redirect('/products');
			return;
		}

		AuditLogModel::log(current_user()['id'] ?? null, 'PURGE', 'product', $productId, [
			'sku' => $product['sku'] ?? null,
			'name' => $product['name'] ?? null,
		]);
		flash('success', 'Le produit a été supprimé définitivement.');
		Flight::redirect('/products');
	}

	private static function form(array $product, array $errors): void
	{
		page('products/form', [
			'product' => $product,
			'errors' => $errors,
			'categories' => ProductModel::categories(),
		], 'Ajouter un produit');
	}
}
