<section class="WWTable">
    <section class="depth-1">
        <h2>Categorias</h2>
    </section>
    <table>
        <thead>
            <tr>
                <th>Codigo de la categoria</th>
                <th>Nombre de la categoria</th>
                <th>
                    {{if canEdit}}<a class="btn btn-nuevo" href="index.php?page=Mnt-Categorias-CategoriaForm&mode=INS">Nueva categoría</a>{{endif canEdit}}
                </th>
            </tr>
        </thead>
        <tbody>
            {{foreach categorias}}
            <tr>
                <td>{{catcod}}</td>
                <td>{{catnombre}}</td>
                <td>
                    <a href="index.php?page=Mnt-Categorias-CategoriaForm&mode=DSP&catcod={{catcod}}">Ver</a>
                    {{if canEdit}}<br/>
                    <a href="index.php?page=Mnt-Categorias-CategoriaForm&mode=UPD&catcod={{catcod}}">Editar</a><br/>
                    <a href="index.php?page=Mnt-Categorias-CategoriaForm&mode=DEL&catcod={{catcod}}">Eliminar</a>{{endif canEdit}}
                </td>
            </tr>
            {{endfor categorias}}
        </tbody>
    </table>
</section>
