<?php

namespace app\controllers;

class GestionnaireController extends RoleController
{
	public function dashboard(): void
	{
		$user = $this->requireRole(['gestionnaire']);
		if ($user === null) {
			return;
		}

		page('gestionnaire/dashboard', ['user' => $user], 'Espace gestionnaire');
	}
}
