import 'package:flutter/material.dart';

import '../state/app_state.dart';
import '../widgets/product_card.dart';
import 'detalle_producto_view.dart';

class CatalogoView extends StatefulWidget {
  const CatalogoView({super.key, required this.estado});

  final AppState estado;

  @override
  State<CatalogoView> createState() => _CatalogoViewState();
}

class _CatalogoViewState extends State<CatalogoView>
    with AutomaticKeepAliveClientMixin {
  final _busqueda = TextEditingController();
  final _foco = FocusNode();

  @override
  bool get wantKeepAlive => true;

  @override
  void dispose() {
    _busqueda.dispose();
    _foco.dispose();
    super.dispose();
  }

  void _activarBusqueda() {
    widget.estado.activarBusqueda();
    _foco.requestFocus();
  }

  void _cerrarBusqueda() {
    _busqueda.clear();
    _foco.unfocus();
    widget.estado.cerrarBusqueda();
  }

  @override
  Widget build(BuildContext context) {
    super.build(context);
    final estado = widget.estado;
    final detalle = estado.detalleProducto;

    if (detalle != null) {
      return DetalleProductoView(estado: estado);
    }

    final productos = estado.productosFiltrados();

    final contenido = Column(
      children: [
        _BarraBusqueda(
          controlador: _busqueda,
          foco: _foco,
          estado: estado,
          onActivar: _activarBusqueda,
          onCerrar: _cerrarBusqueda,
          activa: estado.busquedaActiva,
        ),
        if (estado.error != null)
          MaterialBanner(
            content: Text(estado.error!),
            leading: const Icon(Icons.info_outline),
            actions: [
              TextButton(
                onPressed: estado.limpiarError,
                child: const Text('Entendido'),
              ),
            ],
          ),
        if (!estado.busquedaActiva) _FiltrosCategoria(estado: estado),
        if (estado.busquedaActiva &&
            estado.consulta.trim().isEmpty &&
            estado.busquedasRecientes.isNotEmpty)
          _BusquedasRecientes(
            estado: estado,
            onUsar: (texto) {
              _busqueda.text = texto;
              estado.usarBusquedaReciente(texto);
            },
          ),
        if (estado.busquedaActiva && estado.consulta.trim().isNotEmpty)
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
            child: Align(
              alignment: Alignment.centerLeft,
              child: Text(
                'Resultados para "${estado.consulta}"',
                style: const TextStyle(fontWeight: FontWeight.w600),
              ),
            ),
          ),
        Expanded(
          child: estado.cargando && estado.productos.isEmpty
              ? const Center(child: CircularProgressIndicator())
              : productos.isEmpty
              ? const Center(child: Text('No se encontraron productos.'))
              : LayoutBuilder(
                  builder: (context, restricciones) {
                    final ancho = (restricciones.maxWidth - 8) / 2;
                    final columnas = ancho >= 150 ? 2 : 1;
                    return GridView.builder(
                      controller: estado.scrollCatalogo,
                      padding: const EdgeInsets.fromLTRB(2, 4, 2, 8),
                      gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                        crossAxisCount: columnas,
                        crossAxisSpacing: 2,
                        mainAxisSpacing: 2,
                        childAspectRatio: ancho >= 150 ? 0.72 : 0.95,
                      ),
                      itemCount: productos.length,
                      itemBuilder: (context, indice) {
                        final producto = productos[indice];
                        return ProductCard(
                          estado: estado,
                          producto: producto,
                          onAbrirDetalle: () => estado.abrirDetalle(producto),
                        );
                      },
                    );
                  },
                ),
        ),
      ],
    );

    return contenido;
  }
}

class _BarraBusqueda extends StatelessWidget {
  const _BarraBusqueda({
    required this.controlador,
    required this.foco,
    required this.estado,
    required this.onActivar,
    required this.onCerrar,
    required this.activa,
  });

  final TextEditingController controlador;
  final FocusNode foco;
  final AppState estado;
  final VoidCallback onActivar;
  final VoidCallback onCerrar;
  final bool activa;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Padding(
      padding: const EdgeInsets.fromLTRB(8, 8, 8, 4),
      child: Row(
        children: [
          if (activa)
            IconButton(
              icon: const Icon(Icons.arrow_back),
              onPressed: onCerrar,
            ),
          Expanded(
            child: TextField(
              controller: controlador,
              focusNode: foco,
              onTap: onActivar,
              onChanged: (valor) {
                estado.activarBusqueda();
                estado.cambiarConsulta(valor);
              },
              onSubmitted: (_) {
                estado.confirmarBusqueda();
                foco.unfocus();
              },
              decoration: InputDecoration(
                hintText: 'Buscar producto...',
                prefixIcon: const Icon(Icons.search),
                filled: true,
                fillColor: theme.colorScheme.surfaceContainerHighest,
                contentPadding: const EdgeInsets.symmetric(vertical: 8),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(999),
                  borderSide: BorderSide.none,
                ),
              ),
            ),
          ),
          if (activa || controlador.text.isNotEmpty)
            IconButton(
              icon: const Icon(Icons.close),
              onPressed: () {
                controlador.clear();
                estado.cambiarConsulta('');
                if (activa) {
                  foco.requestFocus();
                } else {
                  foco.unfocus();
                }
              },
            ),
        ],
      ),
    );
  }
}

class _FiltrosCategoria extends StatelessWidget {
  const _FiltrosCategoria({required this.estado});

  final AppState estado;

  @override
  Widget build(BuildContext context) {
    final nombres = ['Todos', ...estado.categorias.map((c) => c.nombre)];

    return SizedBox(
      height: 52,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        itemCount: nombres.length,
        separatorBuilder: (_, _) => const SizedBox(width: 8),
        itemBuilder: (context, indice) {
          final nombre = nombres[indice];
          final seleccionado =
              estado.categoriaSeleccionada == null && nombre == 'Todos' ||
              estado.categoriaSeleccionada == nombre;
          return FilterChip(
            label: Text(nombre),
            selected: seleccionado,
            onSelected: (_) => estado.seleccionarCategoria(nombre),
          );
        },
      ),
    );
  }
}

class _BusquedasRecientes extends StatelessWidget {
  const _BusquedasRecientes({required this.estado, required this.onUsar});

  final AppState estado;
  final ValueChanged<String> onUsar;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Búsquedas recientes:',
            style: TextStyle(fontWeight: FontWeight.w600),
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            children: estado.busquedasRecientes
                .map(
                  (texto) => ActionChip(
                    label: Text(texto),
                    onPressed: () => onUsar(texto),
                  ),
                )
                .toList(),
          ),
        ],
      ),
    );
  }
}
