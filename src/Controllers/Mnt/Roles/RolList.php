<?php

namespace Controllers\Mnt\Roles;

use Controllers\PrivateController;
use Dao\Security\Security as SecurityDao;
use Views\Renderer;

const ROL_LIST_VIEW = "mnt/roles/rolList";

class RolList extends PrivateController
{
    public function run(): void
    {
        $tmp = array();
        foreach (SecurityDao::getAllRoles(true) as $rol) {
            $tmp[] = array(
                "rolescod" => $rol["rolescod"],
                "rolesdsc" => $rol["rolesdsc"],
                "rolesest" => $rol["rolesest"],
                "usuarios" => count(SecurityDao::getUsuariosByRol($rol["rolescod"])),
                "funciones" => count(SecurityDao::getFuncionesByRol($rol["rolescod"]))
            );
        }

        Renderer::render(ROL_LIST_VIEW, array(
            "roles" => $tmp,
            "hasRoles" => count($tmp) > 0,
            "canEdit" => $this->isFeatureAutorized("ROL_EDIT")
        ));
    }
}
