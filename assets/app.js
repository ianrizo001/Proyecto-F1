(function () {
    const metaBase = document.querySelector('meta[name="base-url"]');
    const metaCsrf = document.querySelector('meta[name="csrf-token"]');
    const base = metaBase ? metaBase.content : "/";
    const csrf = metaCsrf ? metaCsrf.content : "";
    const tema = { confirmButtonColor: "#e10600", background: "#20242c", color: "#f3f4f6" };
    const titulos = { success: "¡Listo!", error: "Ups", warning: "Atención", info: "Aviso" };

    function escaparHtml(texto) {
        const div = document.createElement("div");
        div.textContent = texto;
        return div.innerHTML;
    }

    function listaHtml(mensajes) {
        return "<ul class=\"text-start mb-0\">" + mensajes.map(function (m) {
            return "<li>" + escaparHtml(m) + "</li>";
        }).join("") + "</ul>";
    }

    function alerta(icono, titulo, texto, html) {
        const opciones = Object.assign({ icon: icono, title: titulo }, tema);
        if (html) {
            opciones.html = html;
        } else {
            opciones.text = texto;
        }
        return Swal.fire(opciones);
    }

    function aviso(icono, titulo) {
        return Swal.fire(Object.assign({
            toast: true,
            position: "top-end",
            icon: icono,
            title: titulo,
            showConfirmButton: false,
            timer: 2200,
            timerProgressBar: true
        }, tema));
    }

    function falloRed() {
        alerta("error", "Sin conexión", "No se pudo comunicar con el servidor. Revisa tu conexión e inténtalo de nuevo.");
    }

    function enviar(url, cuerpo) {
        return fetch(url, {
            method: "POST",
            credentials: "same-origin",
            body: cuerpo,
            headers: {
                "X-Requested-With": "XMLHttpRequest",
                "Accept": "application/json",
                "X-CSRF-Token": csrf
            }
        }).then(function (respuesta) {
            return respuesta.json().catch(function () {
                return { ok: false, mensaje: "Respuesta inválida del servidor." };
            }).then(function (datos) {
                return { estado: respuesta.status, datos: datos };
            });
        });
    }

    function sesionTerminada(resultado) {
        if (resultado.estado === 401 && resultado.datos && resultado.datos.login) {
            alerta("warning", "Sesión terminada", resultado.datos.mensaje).then(function () {
                window.location.href = resultado.datos.login;
            });
            return true;
        }
        return false;
    }

    function confirmar(titulo, texto, botonTexto) {
        return Swal.fire(Object.assign({
            icon: "warning",
            title: titulo,
            text: texto,
            showCancelButton: true,
            confirmButtonText: botonTexto,
            cancelButtonText: "Cancelar",
            cancelButtonColor: "#343a46",
            reverseButtons: true,
            focusCancel: true
        }, tema));
    }

    if (Array.isArray(window.FLASH) && window.FLASH.length) {
        window.FLASH.reduce(function (cadena, mensaje) {
            return cadena.then(function () {
                return alerta(mensaje.tipo, titulos[mensaje.tipo] || "Aviso", mensaje.mensaje);
            });
        }, Promise.resolve());
    }

    document.querySelectorAll("[data-toggle-clave]").forEach(function (boton) {
        boton.addEventListener("click", function () {
            const campo = document.getElementById(boton.dataset.toggleClave);
            if (!campo) {
                return;
            }
            const visible = campo.type === "text";
            campo.type = visible ? "password" : "text";
            const icono = boton.querySelector("i");
            if (icono) {
                icono.className = visible ? "fa-regular fa-eye" : "fa-regular fa-eye-slash";
            }
        });
    });

    const formLogin = document.getElementById("form-login");
    if (formLogin) {
        formLogin.addEventListener("submit", function (evento) {
            const correo = document.getElementById("correo");
            const clave = document.getElementById("clave");
            if (!correo.checkValidity() || clave.value === "") {
                evento.preventDefault();
                alerta("warning", "Revisa tus datos", "Escribe un correo válido y tu contraseña.");
            }
        });
    }

    const formRegistro = document.getElementById("form-registro");
    if (formRegistro) {
        formRegistro.addEventListener("submit", function (evento) {
            const errores = [];
            const nombre = document.getElementById("nombre").value.trim();
            const correo = document.getElementById("correo");
            const clave = document.getElementById("clave").value;
            const confirmacion = document.getElementById("confirmar").value;
            if (nombre.length < 3) {
                errores.push("El nombre debe tener al menos 3 caracteres.");
            }
            if (!correo.checkValidity()) {
                errores.push("Escribe un correo electrónico válido.");
            }
            if (clave.length < 8 || !/[A-Za-z]/.test(clave) || !/\d/.test(clave)) {
                errores.push("La contraseña debe tener al menos 8 caracteres, con letras y números.");
            }
            if (clave !== confirmacion) {
                errores.push("Las contraseñas no coinciden.");
            }
            if (errores.length) {
                evento.preventDefault();
                alerta("warning", "Revisa el formulario", null, listaHtml(errores));
            }
        });
    }

    document.querySelectorAll("[data-lista]").forEach(function (contenedor) {
        const formulario = document.querySelector("[data-filtros][data-destino=\"#" + contenedor.id + "\"]");
        let temporizador = null;
        let solicitud = 0;
        let paginaActual = 1;

        function cargar(pagina) {
            const parametros = new URLSearchParams();
            if (formulario) {
                new FormData(formulario).forEach(function (valor, clave) {
                    if (typeof valor === "string" && valor.trim() !== "") {
                        parametros.set(clave, valor.trim());
                    }
                });
            }
            paginaActual = pagina || 1;
            parametros.set("pagina", paginaActual);
            const numero = ++solicitud;
            contenedor.classList.add("cargando");
            fetch(contenedor.dataset.endpoint + "?" + parametros.toString(), {
                credentials: "same-origin",
                headers: { "X-Requested-With": "XMLHttpRequest" }
            }).then(function (respuesta) {
                if (respuesta.status === 401) {
                    return respuesta.json().then(function (datos) {
                        window.location.href = datos.login || base + "login.php";
                        return null;
                    });
                }
                if (!respuesta.ok) {
                    throw new Error("estado " + respuesta.status);
                }
                return respuesta.text();
            }).then(function (html) {
                if (html !== null && numero === solicitud) {
                    contenedor.innerHTML = html;
                }
            }).catch(falloRed).finally(function () {
                if (numero === solicitud) {
                    contenedor.classList.remove("cargando");
                }
            });
        }

        if (formulario) {
            formulario.addEventListener("submit", function (evento) {
                evento.preventDefault();
                cargar(1);
            });
            formulario.addEventListener("input", function (evento) {
                if (evento.target.tagName === "INPUT") {
                    clearTimeout(temporizador);
                    temporizador = setTimeout(function () { cargar(1); }, 300);
                }
            });
            formulario.addEventListener("change", function (evento) {
                if (evento.target.tagName === "SELECT") {
                    cargar(1);
                }
            });
        }

        contenedor.addEventListener("click", function (evento) {
            const paginacion = evento.target.closest("[data-pagina]");
            if (paginacion && !paginacion.disabled) {
                cargar(parseInt(paginacion.dataset.pagina, 10));
                contenedor.scrollIntoView({ behavior: "smooth", block: "start" });
                return;
            }
            const eliminar = evento.target.closest(".btn-eliminar");
            if (!eliminar) {
                return;
            }
            confirmar(
                "¿Eliminar publicación?",
                "Se eliminará «" + eliminar.dataset.titulo + "» junto con sus archivos. Esta acción no se puede deshacer.",
                "Sí, eliminar"
            ).then(function (decision) {
                if (!decision.isConfirmed) {
                    return;
                }
                const datos = new FormData();
                datos.append("id", eliminar.dataset.id);
                datos.append("csrf", csrf);
                enviar(base + "panel/eliminar.php", datos).then(function (resultado) {
                    if (sesionTerminada(resultado)) {
                        return;
                    }
                    if (resultado.datos.ok) {
                        aviso("success", resultado.datos.mensaje);
                        cargar(paginaActual);
                    } else {
                        alerta("error", "No se pudo eliminar", resultado.datos.mensaje);
                    }
                }).catch(falloRed);
            });
        });
    });

    const formPublicacion = document.getElementById("form-publicacion");
    if (formPublicacion) {
        const campoContenido = document.getElementById("contenido");
        const botonGuardar = document.getElementById("boton-guardar");
        const campoImagen = document.getElementById("imagen");
        const campoPdf = document.getElementById("pdf");
        const vistaPrevia = document.getElementById("vista-previa");
        let editor = null;

        if (window.ClassicEditor && campoContenido) {
            ClassicEditor.create(campoContenido, {
                toolbar: {
                    items: ["heading", "|", "bold", "italic", "link", "|", "bulletedList", "numberedList", "|", "blockQuote", "insertTable", "|", "undo", "redo"]
                },
                heading: {
                    options: [
                        { model: "paragraph", title: "Párrafo", class: "ck-heading_paragraph" },
                        { model: "heading2", view: "h2", title: "Título 2", class: "ck-heading_heading2" },
                        { model: "heading3", view: "h3", title: "Título 3", class: "ck-heading_heading3" },
                        { model: "heading4", view: "h4", title: "Título 4", class: "ck-heading_heading4" }
                    ]
                },
                placeholder: "Escribe aquí el contenido de tu publicación..."
            }).then(function (instancia) {
                editor = instancia;
            }).catch(function () {
                editor = null;
            });
        }

        function validarArchivo(campo, tipos, etiqueta) {
            const archivo = campo && campo.files && campo.files[0];
            if (!archivo) {
                return null;
            }
            if (tipos.indexOf(archivo.type) === -1) {
                return etiqueta + ": el formato del archivo no es válido.";
            }
            const maximo = parseInt(campo.dataset.max, 10) || 0;
            if (maximo && archivo.size > maximo) {
                return etiqueta + ": supera el tamaño máximo de " + Math.round(maximo / 1048576) + " MB.";
            }
            return null;
        }

        if (campoImagen && vistaPrevia) {
            campoImagen.addEventListener("change", function () {
                const archivo = campoImagen.files && campoImagen.files[0];
                if (archivo && archivo.type.indexOf("image/") === 0) {
                    vistaPrevia.src = URL.createObjectURL(archivo);
                    vistaPrevia.classList.remove("d-none");
                }
            });
        }

        formPublicacion.addEventListener("submit", function (evento) {
            evento.preventDefault();
            if (editor) {
                editor.updateSourceElement();
            }
            formPublicacion.classList.add("was-validated");
            const errores = [];
            if (!formPublicacion.checkValidity()) {
                errores.push("Completa correctamente los campos obligatorios.");
            }
            const texto = campoContenido.value.replace(/<[^>]*>/g, " ").replace(/&nbsp;/g, " ").replace(/\s+/g, " ").trim();
            if (texto.length < 30) {
                errores.push("El contenido debe tener al menos 30 caracteres.");
            }
            const errorImagen = validarArchivo(campoImagen, ["image/jpeg", "image/png", "image/webp"], "Imagen");
            const errorPdf = validarArchivo(campoPdf, ["application/pdf"], "PDF");
            if (errorImagen) {
                errores.push(errorImagen);
            }
            if (errorPdf) {
                errores.push(errorPdf);
            }
            if (errores.length) {
                alerta("warning", "Revisa el formulario", null, listaHtml(errores));
                return;
            }
            botonGuardar.disabled = true;
            const textoOriginal = botonGuardar.innerHTML;
            botonGuardar.innerHTML = "<span class=\"spinner-border spinner-border-sm\" aria-hidden=\"true\"></span> Guardando...";
            enviar(base + "panel/guardar.php", new FormData(formPublicacion)).then(function (resultado) {
                if (sesionTerminada(resultado)) {
                    return;
                }
                if (resultado.datos.ok) {
                    window.location.href = resultado.datos.redirigir;
                    return;
                }
                if (Array.isArray(resultado.datos.errores) && resultado.datos.errores.length) {
                    alerta("warning", resultado.datos.mensaje, null, listaHtml(resultado.datos.errores));
                } else {
                    alerta("error", "No se pudo guardar", resultado.datos.mensaje);
                }
                botonGuardar.disabled = false;
                botonGuardar.innerHTML = textoOriginal;
            }).catch(function () {
                falloRed();
                botonGuardar.disabled = false;
                botonGuardar.innerHTML = textoOriginal;
            });
        });
    }

    const tablaUsuarios = document.getElementById("tabla-usuarios");
    if (tablaUsuarios) {
        function accionUsuario(id, accion, extra) {
            const datos = new FormData();
            datos.append("id", id);
            datos.append("accion", accion);
            datos.append("csrf", csrf);
            Object.keys(extra || {}).forEach(function (clave) {
                datos.append(clave, extra[clave]);
            });
            return enviar(base + "panel/usuario_accion.php", datos).then(function (resultado) {
                if (sesionTerminada(resultado)) {
                    return;
                }
                if (resultado.datos.ok) {
                    aviso("success", resultado.datos.mensaje);
                    setTimeout(function () { window.location.reload(); }, 900);
                } else {
                    alerta("error", "No se pudo completar", resultado.datos.mensaje).then(function () {
                        window.location.reload();
                    });
                }
            }).catch(falloRed);
        }

        tablaUsuarios.addEventListener("change", function (evento) {
            const selector = evento.target.closest(".sel-rol");
            if (selector) {
                accionUsuario(selector.dataset.id, "rol", { rol: selector.value });
            }
        });

        tablaUsuarios.addEventListener("click", function (evento) {
            const estado = evento.target.closest(".btn-estado");
            if (estado) {
                const activo = estado.dataset.activo === "1";
                confirmar(
                    activo ? "¿Desactivar cuenta?" : "¿Activar cuenta?",
                    activo ? "El usuario ya no podrá iniciar sesión." : "El usuario podrá volver a iniciar sesión.",
                    activo ? "Sí, desactivar" : "Sí, activar"
                ).then(function (decision) {
                    if (decision.isConfirmed) {
                        accionUsuario(estado.dataset.id, "estado");
                    }
                });
                return;
            }
            const eliminar = evento.target.closest(".btn-eliminar-usuario");
            if (eliminar) {
                confirmar(
                    "¿Eliminar usuario?",
                    "Se eliminará a «" + eliminar.dataset.nombre + "» junto con todas sus publicaciones y archivos. Esta acción no se puede deshacer.",
                    "Sí, eliminar"
                ).then(function (decision) {
                    if (decision.isConfirmed) {
                        accionUsuario(eliminar.dataset.id, "eliminar");
                    }
                });
            }
        });
    }
})();
