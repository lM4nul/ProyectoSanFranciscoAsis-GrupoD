<section class="WWTable">
    <section class="depth-1">
        <h2>Confirmar compra</h2>
        <p><a href="index.php?page=Mnt-Checkout-Cart">Volver a la carretilla</a></p>
    </section>

    {{if hasItems}}
    <p>Revise su pedido. La disponibilidad se volverá a validar al confirmar la compra.</p>
    <table>
        <thead>
            <tr>
                <th>Producto</th>
                <th>Precio</th>
                <th>Cantidad</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            {{foreach items}}
            <tr>
                <td>{{prodnombre}}</td>
                <td>{{crrprc}}</td>
                <td>{{crrctd}}</td>
                <td>{{subtotal}}</td>
            </tr>
            {{endfor items}}
        </tbody>
    </table>

    <div style="margin-top:16px;">
        <p><strong>Total a confirmar: {{total}} USD</strong></p>
        <form action="index.php?page=Mnt-Checkout-Checkout" method="post">
            <input type="hidden" name="xsftoken" value="{{xsftoken}}" />
            <button type="submit">Confirmar compra</button>
        </form>
    </div>
    {{endif hasItems}}

    {{ifnot hasItems}}
    <p>No hay productos para confirmar. <a href="index.php?page=Mnt-Checkout-Catalogo">Ir al catálogo</a></p>
    {{endifnot hasItems}}
</section>
