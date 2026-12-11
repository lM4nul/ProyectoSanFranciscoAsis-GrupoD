<section class="WWTable">
    <section class="depth-1">
        <h2>Usuarios</h2>
        {{if canEdit}}
        <p><a href="index.php?page=Mnt-Usuarios-UsuarioForm&mode=INS">Nuevo usuario</a></p>
        {{endif canEdit}}
    </section>
    {{if hasUsuarios}}
    <table>
        <thead>
            <tr>
                <th>Código</th>
                <th>Correo</th>
                <th>Nombre</th>
                <th>Estado</th>
                <th>Roles</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            {{foreach usuarios}}
            <tr>
                <td>{{usercod}}</td>
                <td>{{useremail}}</td>
                <td>{{username}}</td>
                <td>{{userest}}</td>
                <td>{{rolesTxt}}</td>
                <td>
                    <a href="index.php?page=Mnt-Usuarios-UsuarioForm&mode=DSP&usercod={{usercod}}">Ver</a>
                    {{if &canEdit}}
                    <a href="index.php?page=Mnt-Usuarios-UsuarioForm&mode=UPD&usercod={{usercod}}">Editar</a>
                    {{endif &canEdit}}
                </td>
            </tr>
            {{endfor usuarios}}
        </tbody>
    </table>
    {{endif hasUsuarios}}
</section>
