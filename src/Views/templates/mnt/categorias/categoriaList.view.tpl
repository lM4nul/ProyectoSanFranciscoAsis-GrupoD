<section class="WWTable">
    <section class="depth-1 inventory-list-header">
        <h2>Categorías</h2>
        {{if canEdit}}
        <a class="btn btn-nuevo" href="index.php?page=Mnt-Categorias-CategoriaForm&mode=INS">Nueva categoría</a>
        {{endif canEdit}}
    </section>
    <table>
        <thead>
            <tr>
                <th>Codigo de la categoria</th>
                <th>Nombre de la categoria</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody>
            {{foreach categorias}}
            <tr>
                <td>{{catcod}}</td>
                <td>{{catnombre}}</td>
                <td>
                    <a href="index.php?page=Mnt-Categorias-CategoriaForm&mode=DSP&catcod={{catcod}}">Ver</a>
                    {{if ~canEdit}}<br/>
                    <a href="index.php?page=Mnt-Categorias-CategoriaForm&mode=UPD&catcod={{catcod}}">Editar</a><br/>
                    <a href="index.php?page=Mnt-Categorias-CategoriaForm&mode=DEL&catcod={{catcod}}">Eliminar</a>{{endif ~canEdit}}
                </td>
            </tr>
            {{endfor categorias}}
        </tbody>
    </table>
</section>
