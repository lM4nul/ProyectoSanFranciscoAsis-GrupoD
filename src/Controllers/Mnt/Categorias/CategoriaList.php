<?php

namespace Controllers\Mnt\Categorias;

use Controllers\PublicController;
use Dao\Store\Categoria as CategoriaDao;
use Views\Renderer;


const CATEGORIA_LIST_VIEW = "mnt/categorias/categoriaList";
class CategoriaList extends PublicController
{
    public function run(): void
    {
        $viewData = [
            "categorias" => CategoriaDao::getAll()
        ];
        Renderer::render(
            CATEGORIA_LIST_VIEW,
            $viewData
        );
    }
}
