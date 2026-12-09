<?php

namespace app\controllers;

class UserController extends RoleController
{
	public function dashboard(): void
	{
		$user = $this->requireRole(['utilisateur']);
		if ($user === null) {
			return;
		}

		page('user/dashboard', ['user' => $user], 'Mon espace');
	}
}
