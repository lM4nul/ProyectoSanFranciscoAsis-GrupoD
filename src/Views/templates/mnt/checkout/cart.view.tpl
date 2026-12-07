<section class="WWTable">
    <section class="depth-1">
        <h2>Mi carretilla</h2>
        <p><a href="index.php?page=Mnt-Checkout-Catalogo">Seguir comprando</a></p>
        {{if showLoginMsg}}
        <p><strong>Nota:</strong> Debe <a href="index.php?page=Sec_Login">iniciar sesión</a> para usar la carretilla y confirmar compras.</p>
        {{endif showLoginMsg}}
    </section>

    {{if hasItems}}
    <table>
        <thead>
            <tr>
                <th>Producto</th>
                <th>Precio reservado</th>
                <th>Cantidad</th>
                <th>Subtotal</th>
                <th>Reserva expira</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            {{foreach items}}
            <tr>
                <td>{{prodnombre}}</td>
                <td>{{crrprc}}</td>
                <td>
                    <form action="index.php?page=Mnt-Checkout-CartUpdate" method="post" style="display:inline;">
                        <input type="hidden" name="xsftoken" value="{{~xsftoken}}" />
                        <input type="hidden" name="prodcod" value="{{prodcod}}" />
                        <input type="number" name="crrctd" min="1" value="{{crrctd}}" style="width:70px;" />
                        <button type="submit">Actualizar</button>
                    </form>
                </td>
                <td>{{subtotal}}</td>
                <td>{{crrexpira}}</td>
                <td>
                    <form action="index.php?page=Mnt-Checkout-CartRemove" method="post" style="display:inline;">
                        <input type="hidden" name="xsftoken" value="{{~xsftoken}}" />
                        <input type="hidden" name="prodcod" value="{{prodcod}}" />
                        <button type="submit">Quitar</button>
                    </form>
                </td>
            </tr>
            {{endfor items}}
        </tbody>
    </table>

    <div style="margin-top:16px;">
        <p><strong>Total: {{total}}</strong></p>
        <form action="index.php?page=Mnt-Checkout-CartClear" method="post" style="display:inline; margin-right:10px;">
            <input type="hidden" name="xsftoken" value="{{xsftoken}}" />
            <button type="submit">Vaciar carretilla</button>
        </form>
        <a href="index.php?page=Mnt-Checkout-Checkout">Continuar a confirmar compra</a>
    </div>
    {{endif hasItems}}

    {{ifnot hasItems}}
    <p>No hay productos en la carretilla.</p>
    {{endifnot hasItems}}
</section>
