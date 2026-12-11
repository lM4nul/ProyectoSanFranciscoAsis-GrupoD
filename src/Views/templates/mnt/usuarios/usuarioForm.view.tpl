<section class="depth-1">
    <h2>{{modeDsc}} - Usuario</h2>
    {{if error}}<p>{{error}}</p>{{endif error}}
    <form class="grid" method="post" action="index.php?page=Mnt-Usuarios-UsuarioForm">
        <input type="hidden" name="xsftoken" value="{{xsftoken}}" />
        <input type="hidden" name="mode" value="{{mode}}" />
        <input type="hidden" name="usercod" value="{{usercod}}" />

        <label for="txtEmail">Correo electrónico</label>
        <input type="email" id="txtEmail" name="txtEmail" value="{{useremail}}" {{if soloLectura}}readonly{{endif soloLectura}} required />

        <label for="txtUsername">Nombre</label>
        <input type="text" id="txtUsername" name="txtUsername" value="{{username}}" {{if soloLectura}}readonly{{endif soloLectura}} required />

        <label for="txtPswd">Contraseña{{if isUPD}} <small>(dejar vacía para mantener la actual)</small>{{endif isUPD}}</label>
        <input type="password" id="txtPswd" name="txtPswd" value="" {{if isINS}}required{{endif isINS}} {{if soloLectura}}readonly{{endif soloLectura}} />
        {{if passwordError}}<small class="password-requirements">{{passwordError}}</small>{{endif passwordError}}

        <label for="userest">Estado</label>
        <select id="userest" name="userest" {{if soloLectura}}disabled{{endif soloLectura}}>
            {{foreach estados}}
            <option value="{{cod}}" {{selectedAttr}}>{{dsc}}</option>
            {{endfor estados}}
        </select>

        <fieldset>
            <legend>Roles</legend>
            {{foreach roles}}
            <label>
                <input type="checkbox" name="roles[]" value="{{rolescod}}" {{checkedAttr}} {{if &soloLectura}}disabled{{endif &soloLectura}} /> {{rolesdsc}}
            </label>
            {{endfor roles}}
        </fieldset>

        {{if showGuardar}}
        <button type="submit">Guardar</button>
        {{endif showGuardar}}
        <a href="index.php?page=Mnt-Usuarios-UsuarioList">Volver</a>
    </form>
</section>