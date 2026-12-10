<section class="WWTable">
    <section class="depth-1">
        <h2>Reportería de ventas</h2>
    </section>

    <form class="grid" method="get" action="index.php">
        <input type="hidden" name="page" value="Rpts-Ventas" />
        <label for="desde">Desde</label>
        <input type="date" id="desde" name="desde" value="{{desde}}" />
        <label for="hasta">Hasta</label>
        <input type="date" id="hasta" name="hasta" value="{{hasta}}" />
        <label for="estado">Estado</label>
        <select id="estado" name="estado">
            {{foreach estados}}
            <option value="{{cod}}" {{selectedAttr}}>{{dsc}}</option>
            {{endfor estados}}
        </select>
        <label for="prodcod">Producto</label>
        <select id="prodcod" name="prodcod">
            <option value="0">Todos</option>
            {{foreach productos}}
            <option value="{{prodcod}}" {{selectedAttr}}>{{prodnombre}}</option>
            {{endfor productos}}
        </select>
        <label for="usercod">Usuario</label>
        <select id="usercod" name="usercod">
            <option value="0">Todos</option>
            {{foreach usuarios}}
            <option value="{{usercod}}" {{selectedAttr}}>{{useremail}}</option>
            {{endfor usuarios}}
        </select>
        <button type="submit">Filtrar</button>
    </form>

    <section class="depth-1">
        <h3>Resumen por producto</h3>
        <p>Total productos: {{totalProductos}}</p>
    </section>
    {{if hasPorProducto}}
    <table>
        <thead>
            <tr>
                <th>Producto</th>
                <th>Unidades</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            {{foreach porProducto}}
            <tr>
                <td>{{prodnombre}}</td>
                <td>{{unidades}}</td>
                <td>{{subtotal}}</td>
            </tr>
            {{endfor porProducto}}
        </tbody>
    </table>
    {{endif hasPorProducto}}

    <section class="depth-1">
        <h3>Detalle de ventas</h3>
        <p>Total ventas: {{totalVentas}}</p>
    </section>
    {{if hasVentas}}
    <table>
        <thead>
            <tr>
                <th>Venta</th>
                <th>Fecha</th>
                <th>Cliente</th>
                <th>Productos</th>
                <th>Total</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            {{foreach ventas}}
            <tr>
                <td>{{ventacod}}</td>
                <td>{{ventafch}}</td>
                <td>{{useremail}}</td>
                <td>{{productos}}</td>
                <td>{{ventatotal}}</td>
                <td>{{ventaest}}</td>
            </tr>
            {{endfor ventas}}
        </tbody>
    </table>
    {{endif hasVentas}}
</section>
