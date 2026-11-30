<section class="WWTable">
    <section class="depth-1">
        <h2>Ventas</h2>
    </section>
    <table>
        <thead>
            <tr>
                <th>Codigo de la venta</th>
                <th>Usuario</th>
                <th>Fecha</th>
                <th>Total</th>
                <th>Estado</th>
                <th>Referencia de pago</th>
                <th>Descripcion</th>
                <th>
                    <a href="index.php?page=Mnt-Ventas-VentaForm&mode=INS">Nueva</a>
                </th>
            </tr>
        </thead>
        <tbody>
            {{foreach ventas}}
            <tr>
                <td>{{ventacod}}</td>
                <td>{{username}}</td>
                <td>{{ventafch}}</td>
                <td>{{ventatotal}}</td>
                <td>{{ventaest}}</td>
                <td>{{ventapagoref}}</td>
                <td>{{ventadsc}}</td>
                <td>
                    <a href="index.php?page=Mnt-Ventas-VentaForm&mode=DSP&ventacod={{ventacod}}">Ver</a><br/>
                    <a href="index.php?page=Mnt-Ventas-VentaForm&mode=UPD&ventacod={{ventacod}}">Editar</a><br/>
                    <a href="index.php?page=Mnt-Ventas-VentaForm&mode=DEL&ventacod={{ventacod}}">Eliminar</a><br/>
                    <a href="index.php?page=Mnt-Ventas-DetalleVentaList&ventacod={{ventacod}}">Detalles</a><br/>
                </td>
            </tr>
            {{endfor ventas}}
        </tbody>
    </table>
</section>
