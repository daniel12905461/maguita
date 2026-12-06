import 'package:flutter/widgets.dart';

import '../models/carrito_item.dart';
import '../models/categoria.dart';
import '../models/cliente.dart';
import '../models/producto.dart';
import '../models/unidad_venta.dart';
import '../models/usuario.dart';
import '../services/api_service.dart';
import '../services/autenticacion_service.dart';
import '../services/catalogo_service.dart';
import '../services/sesion_service.dart';
import '../services/ventas_service.dart';

class AppState extends ChangeNotifier {
  AppState(this._api, this._sesion)
    : _autenticacion = AutenticacionService(_api),
      _catalogo = CatalogoService(_api),
      _ventas = VentasService(_api) {
    _token = _sesion.token;
    _nombreUsuario = _sesion.nombreUsuario ?? '';
    _roles = List<String>.from(_sesion.roles);
    _carrito = _sesion.carrito;
    _clienteSeleccionado = _sesion.cliente;
    _busquedasRecientes = List<String>.from(_sesion.busquedasRecientes);
    _api.token = _token;
  }

  final ApiService _api;
  final SesionService _sesion;
  final AutenticacionService _autenticacion;
  final CatalogoService _catalogo;
  final VentasService _ventas;

  String? _token;
  String _nombreUsuario = '';
  List<String> _roles = [];

  List<Producto> _productos = [];
  List<Categoria> _categorias = [];
  List<CarritoItem> _carrito = [];
  List<Cliente> _resultadosClientes = [];
  List<String> _busquedasRecientes = [];

  Cliente? _clienteSeleccionado;
  Producto? _detalleProducto;
  UnidadVenta? _detalleUnidad;
  int _detalleCantidad = 1;

  final Map<String, int> _cantidadesCatalogo = {};
  final Map<int, UnidadVenta> _unidadesCatalogo = {};

  String _consulta = '';
  String? _categoriaSeleccionada;
  bool _busquedaActiva = false;
  bool _enCheckout = false;
  int _indicePestana = 0;

  String _metodoPago = 'efectivo';
  String _montoRecibido = '';
  Map<String, dynamic>? _ventaConfirmada;

  bool _cargando = false;
  bool _procesando = false;
  String? _error;

  final ScrollController scrollCatalogo = ScrollController();

  String get baseUrl => _api.baseUrl;
  String? get token => _token;
  String get nombreUsuario => _nombreUsuario;
  List<String> get roles => List.unmodifiable(_roles);
  bool get autenticado => _token != null && _token!.isNotEmpty;
  bool get esAdministrador => _roles.contains('administrador');

  List<Producto> get productos => List.unmodifiable(_productos);
  List<Categoria> get categorias => List.unmodifiable(_categorias);
  List<CarritoItem> get carrito => List.unmodifiable(_carrito);
  List<Cliente> get resultadosClientes =>
      List.unmodifiable(_resultadosClientes);
  List<String> get busquedasRecientes => List.unmodifiable(_busquedasRecientes);

  Cliente? get clienteSeleccionado => _clienteSeleccionado;
  Producto? get detalleProducto => _detalleProducto;
  UnidadVenta? get detalleUnidad => _detalleUnidad;
  int get detalleCantidad => _detalleCantidad;

  String get consulta => _consulta;
  String? get categoriaSeleccionada => _categoriaSeleccionada;
  bool get busquedaActiva => _busquedaActiva;
  bool get enCheckout => _enCheckout;
  int get indicePestana => _indicePestana;

  String get metodoPago => _metodoPago;
  String get montoRecibido => _montoRecibido;
  Map<String, dynamic>? get ventaConfirmada => _ventaConfirmada;

  bool get cargando => _cargando;
  bool get procesando => _procesando;
  String? get error => _error;

  int get totalItems =>
      _carrito.fold<int>(0, (suma, item) => suma + item.cantidad);

  double get totalCarrito =>
      _carrito.fold<double>(0, (suma, item) => suma + item.subtotal);

  String get inicialUsuario {
    final fuente = _nombreUsuario.isNotEmpty ? _nombreUsuario : 'caserita';
    return fuente[0].toUpperCase();
  }

  double get vuelto {
    if (_metodoPago == 'qr') return 0;
    final recibido = double.tryParse(_montoRecibido.replaceAll(',', '.')) ?? 0;
    final calculado = recibido - totalCarrito;
    return calculado > 0 ? calculado : 0;
  }

  Future<void> inicializar() async {
    if (!autenticado) return;

    _cargando = true;
    notifyListeners();

    try {
      final usuario = await _autenticacion.yo();
      _aplicarUsuario(usuario);
    } catch (_) {
      await cerrarSesion(notificar: false);
      _cargando = false;
      notifyListeners();
      return;
    }

    await Future.wait([
      cargarCatalogo(),
      cargarCategorias(),
    ], eagerError: false);
  }

  Future<void> iniciarSesion(String correo, String contrasena) async {
    await _autenticar(
      () => _autenticacion.iniciarSesion(
        correo: correo.trim(),
        contrasena: contrasena,
      ),
    );
  }

  Future<void> registrar({
    required String nombre,
    required String correo,
    required String contrasena,
  }) async {
    await _autenticar(
      () => _autenticacion.registrar(
        nombre: nombre.trim(),
        correo: correo.trim(),
        contrasena: contrasena,
      ),
    );
  }

  Future<void> _autenticar(
    Future<UsuarioAutenticado> Function() peticion,
  ) async {
    _procesando = true;
    _error = null;
    notifyListeners();

    try {
      final usuario = await peticion();
      if (usuario.token.isEmpty) {
        throw StateError('La API no devolvió un token.');
      }

      _token = usuario.token;
      _api.token = usuario.token;
      _aplicarUsuario(usuario);
      await _sesion.guardarSesion(
        token: usuario.token,
        nombre: _nombreUsuario,
        roles: _roles,
      );

      _indicePestana = 0;
      _enCheckout = false;
      await Future.wait([
        cargarCatalogo(),
        cargarCategorias(),
      ], eagerError: false);
    } on ApiException catch (e) {
      _error = e.mensaje;
    } catch (_) {
      _error = 'No se pudo conectar con la API.';
    } finally {
      _procesando = false;
      notifyListeners();
    }
  }

  void _aplicarUsuario(UsuarioAutenticado usuario) {
    _nombreUsuario = usuario.nombre;
    _roles = List<String>.from(usuario.roles);
  }

  Future<void> cargarCatalogo() async {
    _cargando = true;
    _error = null;
    notifyListeners();

    try {
      _productos = await _catalogo.productos();
      _sincronizarCarritoConCatalogo();
    } on ApiException catch (e) {
      _error = e.mensaje;
    } catch (_) {
      _error = 'No se pudo cargar el catálogo.';
    } finally {
      _cargando = false;
      notifyListeners();
    }
  }

  Future<void> cargarCategorias() async {
    try {
      _categorias = await _catalogo.categorias();
      notifyListeners();
    } catch (_) {}
  }

  void _sincronizarCarritoConCatalogo() {
    if (_carrito.isEmpty) return;
    _carrito = _carrito.map((item) {
      final actual = _productos
          .where((p) => p.id == item.producto.id)
          .firstOrNull;
      if (actual == null) return item;
      final unidad = actual.unidades.where(
        (u) => u.unidadId == item.unidad.unidadId,
      );
      return CarritoItem(
        producto: actual,
        unidad: unidad.isEmpty ? item.unidad : unidad.first,
        cantidad: item.cantidad,
      );
    }).toList();
    _sesion.guardarCarrito(_carrito);
  }

  void activarBusqueda() {
    _busquedaActiva = true;
    notifyListeners();
  }

  void cambiarConsulta(String valor) {
    _consulta = valor;
    notifyListeners();
  }

  void confirmarBusqueda() {
    final texto = _consulta.trim();
    if (texto.isEmpty) return;
    _busquedasRecientes.removeWhere(
      (b) => b.toLowerCase() == texto.toLowerCase(),
    );
    _busquedasRecientes.insert(0, texto);
    if (_busquedasRecientes.length > 5) {
      _busquedasRecientes = _busquedasRecientes.sublist(0, 5);
    }
    _sesion.guardarBusquedas(_busquedasRecientes);
    notifyListeners();
  }

  void usarBusquedaReciente(String texto) {
    _busquedaActiva = true;
    _consulta = texto;
    confirmarBusqueda();
  }

  void cerrarBusqueda() {
    _busquedaActiva = false;
    _consulta = '';
    notifyListeners();
  }

  void seleccionarCategoria(String? nombre) {
    _categoriaSeleccionada = nombre == 'Todos' ? null : nombre;
    notifyListeners();
  }

  List<Producto> productosFiltrados() {
    final texto = _consulta.trim().toLowerCase();
    return _productos.where((producto) {
      final coincideTexto =
          texto.isEmpty ||
          producto.nombre.toLowerCase().contains(texto) ||
          producto.codigoProducto.toLowerCase().contains(texto);
      final coincideCategoria =
          _categoriaSeleccionada == null ||
          producto.categoria?.nombre == _categoriaSeleccionada;
      return coincideTexto && coincideCategoria;
    }).toList();
  }

  UnidadVenta unidadDeTarjeta(Producto producto) {
    final guardada = _unidadesCatalogo[producto.id];
    if (guardada != null) {
      final coincide = producto.unidades.where(
        (u) => u.unidadId == guardada.unidadId,
      );
      if (coincide.isNotEmpty) return coincide.first;
    }
    return producto.unidadPrincipal ?? _unidadPorDefecto;
  }

  void cambiarUnidadTarjeta(Producto producto, UnidadVenta unidad) {
    _unidadesCatalogo[producto.id] = unidad;
    final clave = '${producto.id}:${unidad.unidadId}';
    final actual = _cantidadesCatalogo[clave] ?? 0;
    _cantidadesCatalogo[clave] = actual < 1 ? 1 : actual;
    notifyListeners();
  }

  int cantidadDeTarjeta(Producto producto, UnidadVenta unidad) {
    return _cantidadesCatalogo['${producto.id}:${unidad.unidadId}'] ?? 0;
  }

  void cambiarCantidadTarjeta(
    Producto producto,
    UnidadVenta unidad,
    int delta,
  ) {
    final clave = '${producto.id}:${unidad.unidadId}';
    final actual = _cantidadesCatalogo[clave] ?? 0;
    final nuevo = actual + delta;
    if (nuevo < 1) {
      _cantidadesCatalogo.remove(clave);
      notifyListeners();
      return;
    }
    if (!_hayExistencias(producto, unidad, nuevo)) return;
    _cantidadesCatalogo[clave] = nuevo;
    notifyListeners();
  }

  void agregarTarjetaAlCarrito(Producto producto, UnidadVenta unidad) {
    final cantidad =
        _cantidadesCatalogo['${producto.id}:${unidad.unidadId}'] ?? 1;
    if (!_hayExistencias(producto, unidad, cantidad)) return;
    agregarItem(producto, unidad, cantidad);
  }

  void abrirDetalle(Producto producto) {
    if (_detalleProducto?.id != producto.id) {
      _detalleProducto = producto;
      _detalleUnidad = unidadDeTarjeta(producto);
      _detalleCantidad = cantidadDeTarjeta(producto, _detalleUnidad!);
      if (_detalleCantidad < 1) _detalleCantidad = 1;
    }
    notifyListeners();
  }

  void cerrarDetalle() {
    _detalleProducto = null;
    _detalleUnidad = null;
    _detalleCantidad = 1;
    notifyListeners();
  }

  void cambiarUnidadDetalle(UnidadVenta unidad) {
    _detalleUnidad = unidad;
    _detalleCantidad = 1;
    notifyListeners();
  }

  void cambiarCantidadDetalle(int delta) {
    final producto = _detalleProducto;
    final unidad = _detalleUnidad;
    if (producto == null || unidad == null) return;
    final nuevo = _detalleCantidad + delta;
    if (nuevo < 1) return;
    if (!_hayExistencias(producto, unidad, nuevo)) return;
    _detalleCantidad = nuevo;
    notifyListeners();
  }

  void agregarDetalleAlCarrito() {
    final producto = _detalleProducto;
    final unidad = _detalleUnidad;
    if (producto == null || unidad == null) return;
    if (!_hayExistencias(producto, unidad, _detalleCantidad)) return;
    agregarItem(producto, unidad, _detalleCantidad);
    cerrarDetalle();
  }

  void comprarAhora() {
    final producto = _detalleProducto;
    final unidad = _detalleUnidad;
    if (producto == null || unidad == null) return;
    if (!_hayExistencias(producto, unidad, _detalleCantidad)) return;
    agregarItem(producto, unidad, _detalleCantidad);
    cerrarDetalle();
    _enCheckout = true;
    _indicePestana = 1;
    notifyListeners();
  }

  bool _hayExistencias(Producto producto, UnidadVenta unidad, int cantidad) {
    if (producto.agotado) {
      _error = 'El producto está agotado.';
      notifyListeners();
      return false;
    }
    final disponible = double.tryParse(producto.existencias) ?? 0;
    final requerido = cantidad * unidad.factorNum;
    if (requerido > disponible + 0.000001) {
      _error = 'No hay existencias suficientes para esa cantidad.';
      notifyListeners();
      return false;
    }
    return true;
  }

  void agregarItem(Producto producto, UnidadVenta unidad, int cantidad) {
    final existente = _carrito.where(
      (item) => item.mismaUnidad(producto.id, unidad.unidadId),
    );
    if (existente.isNotEmpty) {
      existente.first.cantidad += cantidad;
    } else {
      _carrito.add(
        CarritoItem(producto: producto, unidad: unidad, cantidad: cantidad),
      );
    }
    _error = null;
    _sesion.guardarCarrito(_carrito);
    notifyListeners();
  }

  void cambiarCantidadItem(CarritoItem item, int delta) {
    final nuevo = item.cantidad + delta;
    if (nuevo < 1) {
      eliminarItem(item);
      return;
    }
    if (!_hayExistencias(item.producto, item.unidad, nuevo)) return;
    item.cantidad = nuevo;
    _sesion.guardarCarrito(_carrito);
    notifyListeners();
  }

  void cambiarUnidadItem(CarritoItem item, UnidadVenta unidad) {
    final otro = _carrito.where(
      (otroItem) =>
          otroItem != item &&
          otroItem.mismaUnidad(item.producto.id, unidad.unidadId),
    );
    if (otro.isNotEmpty) {
      otro.first.cantidad += item.cantidad;
      _carrito.remove(item);
    } else {
      if (!_hayExistencias(item.producto, unidad, item.cantidad)) return;
      final indice = _carrito.indexOf(item);
      _carrito[indice] = CarritoItem(
        producto: item.producto,
        unidad: unidad,
        cantidad: item.cantidad,
      );
    }
    _sesion.guardarCarrito(_carrito);
    notifyListeners();
  }

  void eliminarItem(CarritoItem item) {
    _carrito.remove(item);
    _sesion.guardarCarrito(_carrito);
    notifyListeners();
  }

  void irACarrito() {
    _indicePestana = 1;
    notifyListeners();
  }

  void irACatalogo() {
    _indicePestana = 0;
    notifyListeners();
  }

  void irACheckout() {
    if (_carrito.isEmpty) return;
    _enCheckout = true;
    _indicePestana = 1;
    notifyListeners();
  }

  void volverAlCarrito() {
    _enCheckout = false;
    notifyListeners();
  }

  Future<void> buscarClientes(String texto) async {
    final consulta = texto.trim();
    if (consulta.isEmpty) {
      _resultadosClientes = [];
      notifyListeners();
      return;
    }
    try {
      _resultadosClientes = await _ventas.buscarClientes(consulta);
      notifyListeners();
    } catch (_) {}
  }

  void seleccionarCliente(Cliente cliente) {
    _clienteSeleccionado = cliente;
    _sesion.guardarCliente(cliente);
    notifyListeners();
  }

  Future<void> registrarCliente({
    required String nombres,
    required String apellidoPaterno,
    required String apellidoMaterno,
    required String ci,
    String? celular,
    String? correo,
  }) async {
    _procesando = true;
    _error = null;
    notifyListeners();
    try {
      final cliente = await _ventas.registrarCliente(
        nombres: nombres.trim(),
        apellidoPaterno: apellidoPaterno.trim(),
        apellidoMaterno: apellidoMaterno.trim(),
        ci: ci.trim(),
        celular: celular?.trim(),
        correo: correo?.trim(),
      );
      seleccionarCliente(cliente);
      await buscarClientes(ci.trim());
    } on ApiException catch (e) {
      _error = e.mensaje;
    } catch (_) {
      _error = 'No se pudo registrar el cliente.';
    } finally {
      _procesando = false;
      notifyListeners();
    }
  }

  void cambiarMetodoPago(String metodo) {
    _metodoPago = metodo;
    if (metodo == 'qr') _montoRecibido = totalCarrito.toStringAsFixed(2);
    notifyListeners();
  }

  void cambiarMontoRecibido(String valor) {
    _montoRecibido = valor;
    notifyListeners();
  }

  Future<void> confirmarVenta() async {
    final cliente = _clienteSeleccionado;
    if (cliente == null) {
      _error = 'Selecciona un cliente antes de continuar.';
      notifyListeners();
      return;
    }
    if (_carrito.isEmpty) return;

    _procesando = true;
    _error = null;
    notifyListeners();

    try {
      final recibido = double.tryParse(_montoRecibido.replaceAll(',', '.'));
      _ventaConfirmada = await _ventas.confirmarVenta(
        clienteId: cliente.id,
        metodoPago: _metodoPago,
        montoRecibido: _metodoPago == 'efectivo'
            ? (recibido ?? totalCarrito)
            : null,
        items: _carrito
            .map(
              (item) => {
                'producto_id': item.producto.id,
                'unidad_id': item.unidad.unidadId,
                'cantidad': item.cantidad,
              },
            )
            .toList(),
      );
      _carrito = [];
      await _sesion.guardarCarrito(_carrito);
      await cargarCatalogo();
    } on ApiException catch (e) {
      _error = e.mensaje;
    } catch (_) {
      _error = 'No se pudo registrar la venta.';
    } finally {
      _procesando = false;
      notifyListeners();
    }
  }

  void cerrarComprobante() {
    _ventaConfirmada = null;
    _enCheckout = false;
    _indicePestana = 0;
    notifyListeners();
  }

  void limpiarError() {
    _error = null;
    notifyListeners();
  }

  Future<void> cerrarSesion({bool notificar = true}) async {
    try {
      if (token != null) await _autenticacion.cerrarSesion();
    } catch (_) {}
    await _sesion.limpiarSesion();
    _token = null;
    _api.token = null;
    _roles = [];
    _nombreUsuario = '';
    _detalleProducto = null;
    _detalleUnidad = null;
    _detalleCantidad = 1;
    _enCheckout = false;
    _indicePestana = 0;
    if (notificar) notifyListeners();
  }

  static final UnidadVenta _unidadPorDefecto = UnidadVenta(
    id: 0,
    unidadId: 0,
    nombre: 'unidad',
    simbolo: 'u',
    tipo: 'peso',
    factor: '1',
    precio: '0',
  );

  @override
  void dispose() {
    scrollCatalogo.dispose();
    super.dispose();
  }
}
