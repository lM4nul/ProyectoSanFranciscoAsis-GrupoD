<section class="WWTable" tabindex="0" aria-labelledby="catalog-title">
    <div class="catalog-heading">
        <h1 id="catalog-title">Catálogo de productos</h1>
        {{if isLogged}}
        {{if showCart}}
        <a class="store-button store-button-secondary" href="index.php?page=Mnt-Checkout-Cart">Ver carretilla ({{cartItemCount}})</a>
        {{endif showCart}}
        {{endif isLogged}}
    </div>
    {{if showLoginMsg}}
    <p>Para agregar productos a la carretilla y comprar, <a href="index.php?page=Sec_Login">inicia sesión</a>.</p>
    {{endif showLoginMsg}}
    <table>
        <thead>
            <tr>
                <th>Producto</th>
                <th>Presentación</th>
                <th>Principio activo</th>
                <th>Precio</th>
                <th>Disponible</th>
                <th>Requiere receta</th>
                {{if showAgregarColumna}}
                <th>Agregar a carretilla</th>
                {{endif showAgregarColumna}}
            </tr>
        </thead>
        <tbody>
            {{if hasProductos}}
            {{foreach productos}}
            <tr>
                <td>{{prodnombre}}</td>
                <td>{{prodpresentacion}}</td>
                <td>{{prodprincipio}}</td>
                <td>{{prodprecio}}</td>
                <td>{{disponible}}</td>
                <td>{{requiereRecetaTxt}}</td>
                {{if ~showAgregarColumna}}
                <td>
                    {{if canAdd}}
                    <form action="index.php?page=Mnt-Checkout-CartAdd" method="post">
                        <input type="hidden" name="xsftoken" value="{{~xsftoken}}" />
                        <input type="hidden" name="prodcod" value="{{prodcod}}" />
                        <input type="number" name="crrctd" min="1" max="{{disponible}}" value="1" aria-label="Cantidad de {{prodnombre}}" style="width:70px;" />
                        <button type="submit">Agregar</button>
                    </form>
                    {{endif canAdd}}
                    {{if loginToBuy}}
                    <a href="index.php?page=Sec_Login">Inicie sesión para comprar</a>
                    {{endif loginToBuy}}
                    {{ifnot hayStock}}
                    <span>Sin stock</span>
                    {{endifnot hayStock}}
                </td>
                {{endif ~showAgregarColumna}}
            </tr>
            {{endfor productos}}
            {{endif hasProductos}}
            {{ifnot hasProductos}}
            <tr>
                <td colspan="{{columnasCatalogo}}">No hay productos disponibles.</td>
            </tr>
            {{endifnot hasProductos}}
        </tbody>
    </table>
</section>
