<section class="WWTable">
    <section class="depth-1">
        <h2>Compra confirmada</h2>
    </section>

    <p>La orden fue confirmada correctamente.</p>
    <p><strong>No. de orden:</strong> {{ventacod}}</p>
    <p><strong>Fecha:</strong> {{ventafch}}</p>
    <p><strong>Estado:</strong> {{ventaest}}</p>
    <p><strong>Total:</strong> {{ventatotal}}</p>
    <p><strong>Descripción:</strong> {{ventadsc}}</p>

    <h3>Detalle</h3>
    <table>
        <thead>
            <tr>
                <th>Producto</th>
                <th>Cantidad</th>
                <th>Precio</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            {{if hasDetalle}}
            {{foreach detalle}}
            <tr>
                <td>{{detallenombre}}</td>
                <td>{{detallecantidad}}</td>
                <td>{{detalleprecio}}</td>
                <td>{{detallesubtotal}}</td>
            </tr>
            {{endfor detalle}}
            {{endif hasDetalle}}
        </tbody>
    </table>

    <p style="margin-top:16px;"><a href="index.php?page=Mnt-Checkout-Catalogo">Volver al catálogo</a></p>
</section>
