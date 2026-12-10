<section class="WWTable">
    <section class="depth-1">
        <h2>Roles</h2>
        {{if canEdit}}
        <p><a href="index.php?page=Mnt-Roles-RolForm&mode=INS">Nuevo rol</a></p>
        {{endif canEdit}}
    </section>
    {{if hasRoles}}
    <table>
        <thead>
            <tr>
                <th>Código</th>
                <th>Descripción</th>
                <th>Estado</th>
                <th>Usuarios</th>
                <th>Funciones</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            {{foreach roles}}
            <tr>
                <td>{{rolescod}}</td>
                <td>{{rolesdsc}}</td>
                <td>{{rolesest}}</td>
                <td>{{usuarios}}</td>
                <td>{{funciones}}</td>
                <td>
                    <a href="index.php?page=Mnt-Roles-RolForm&mode=DSP&rolescod={{rolescod}}">Ver</a>
                    {{if &canEdit}}
                    <a href="index.php?page=Mnt-Roles-RolForm&mode=UPD&rolescod={{rolescod}}">Editar</a>
                    {{endif &canEdit}}
                </td>
            </tr>
            {{endfor roles}}
        </tbody>
    </table>
    {{endif hasRoles}}
    {{ifnot hasRoles}}
    <p>No hay roles registrados.</p>
    {{endifnot hasRoles}}
</section>
