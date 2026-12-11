<?php

namespace Controllers\Mnt\Usuarios;

use Controllers\PrivateController;
use Dao\Security\Security as SecurityDao;
use Views\Renderer;

const USUARIO_LIST_VIEW = "mnt/usuarios/usuarioList";
const USUARIO_LIST_URL = "index.php?page=Mnt-Usuarios-UsuarioList";

class UsuarioList extends PrivateController
{
    public function run(): void
    {
        $tmp = array();
        foreach (SecurityDao::getUsuarios() as $usuario) {
            $roles = array();
            foreach (SecurityDao::getRolesByUsuario($usuario["usercod"]) as $rol) {
                $roles[] = $rol["rolescod"];
            }
            $usuario["rolesTxt"] = count($roles) > 0 ? implode(", ", $roles) : "Sin rol";
            $tmp[] = $usuario;
        }

        Renderer::render(USUARIO_LIST_VIEW, array(
            "usuarios" => $tmp,
            "hasUsuarios" => count($tmp) > 0,
            "canEdit" => $this->isFeatureAutorized("USR_EDIT") && \Utilities\Security::isInRol(\Utilities\Security::getUserId(), "ADM")
        ));
    }
}
