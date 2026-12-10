<?php

namespace Controllers\Mnt\Categorias;

use Controllers\PrivateController;
use Dao\Store\Categoria as CategoriaDao;
use Views\Renderer;


const CATEGORIA_LIST_VIEW = "mnt/categorias/categoriaList";
class CategoriaList extends PrivateController
{
    public function run(): void
    {
        $viewData = [
            "categorias" => CategoriaDao::getAll(),
            "canEdit" => $this->isFeatureAutorized("INV_EDIT")
        ];
        Renderer::render(
            CATEGORIA_LIST_VIEW,
            $viewData
        );
    }
}
