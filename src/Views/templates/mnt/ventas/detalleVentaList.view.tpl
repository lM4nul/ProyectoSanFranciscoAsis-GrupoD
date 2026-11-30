<section class="WWTable">
    <section class="depth-1">
        <h2>Detalle de la Venta #{{ventacod}}</h2>
        <p>
            Usuario: {{username}} |
            Fecha: {{ventafch}} |
            Total: {{ventatotal}} |
            Estado: {{ventaest}}
        </p>
    </section>
    <table>
        <thead>
            <tr>
                <th>Codigo del detalle</th>
                <th>Codigo del producto</th>
                <th>Producto</th>
                <th>Nombre en el detalle</th>
                <th>Cantidad</th>
                <th>Precio</th>
                <th>Subtotal</th>
                <th>
                    <a href="index.php?page=Mnt-Ventas-DetalleVentaForm&mode=INS&ventacod={{ventacod}}">Nuevo</a><br/>
                    <a href="index.php?page=Mnt-Ventas-VentaList">Volver</a>
                </th>
            </tr>
        </thead>
        <tbody>
            {{foreach detalles}}
            <tr>
                <td>{{detallecod}}</td>
                <td>{{prodcod}}</td>
                <td>{{prodnombre}}</td>
                <td>{{detallenombre}}</td>
                <td>{{detallecantidad}}</td>
                <td>{{detalleprecio}}</td>
                <td>{{detallesubtotal}}</td>
                <td>
                    <a href="index.php?page=Mnt-Ventas-DetalleVentaForm&mode=DSP&ventacod={{ventacod}}&detallecod={{detallecod}}">Ver</a><br/>
                    <a href="index.php?page=Mnt-Ventas-DetalleVentaForm&mode=UPD&ventacod={{ventacod}}&detallecod={{detallecod}}">Editar</a><br/>
                    <a href="index.php?page=Mnt-Ventas-DetalleVentaForm&mode=DEL&ventacod={{ventacod}}&detallecod={{detallecod}}">Eliminar</a><br/>
                </td>
            </tr>
            {{endfor detalles}}
        </tbody>
    </table>
</section>
