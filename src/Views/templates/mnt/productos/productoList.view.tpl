<section class="WWTable">
    <section class="depth-1 inventory-list-header">
        <h2>Productos</h2>
        {{if canEdit}}
        <a class="btn btn-nuevo" href="index.php?page=Mnt-Productos-ProductoForm&mode=INS">Nuevo producto</a>
        {{endif canEdit}}
    </section>
    <table>
        <thead>
            <tr>
                <th>Codigo del producto</th>
                <th>Codigo de la categoria</th>
                <th>Nombre del producto</th>
                <th>Descripcion del producto</th>
                <th>Principio activo</th>
                <th>Presentacion</th>
                <th>Requiere receta</th>
                <th>Precio</th>
                <th>Stock real</th>
                <th>Reservado</th>
                <th>Disponible</th>
                <th>Imagen</th>
                <th>Estado</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody>
            {{foreach productos}}
            <tr>
                <td>{{prodcod}}</td>
                <td>{{catcod}}</td>
                <td>{{prodnombre}}</td>
                <td>{{proddescripcion}}</td>
                <td>{{prodprincipio}}</td>
                <td>{{prodpresentacion}}</td>
                <td>{{prodrequiereceta}}</td>
                <td>{{prodprecio}}</td>
                <td>{{stockReal}}</td>
                <td>{{stockReservado}}</td>
                <td>{{stockDisponible}}</td>
                <td>{{prodimagen}}</td>
                <td>{{prodest}}</td>
                <td>
                    <a href="index.php?page=Mnt-Productos-ProductoForm&mode=DSP&prodcod={{prodcod}}">Ver</a>
                    {{if ~canEdit}}<br/>
                    <a href="index.php?page=Mnt-Productos-ProductoForm&mode=UPD&prodcod={{prodcod}}">Editar</a><br/>
                    <a href="index.php?page=Mnt-Productos-ProductoForm&mode=DEL&prodcod={{prodcod}}">Eliminar</a>{{endif ~canEdit}}
                </td>
            </tr>
            {{endfor productos}}
        </tbody>
    </table>
</section>
