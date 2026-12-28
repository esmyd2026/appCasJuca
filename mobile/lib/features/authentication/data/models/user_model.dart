class UserModel {
  const UserModel({
    required this.id,
    required this.name,
    required this.lastName,
    required this.username,
    required this.email,
    required this.roles,
    required this.permissions,
  });

  factory UserModel.fromJson(Map<String, dynamic> json) => UserModel(
    id: json['id'] as int,
    name: json['name'] as String? ?? '',
    lastName: json['last_name'] as String? ?? '',
    username: json['username'] as String? ?? '',
    email: json['email'] as String? ?? '',
    roles: (json['roles'] as List<dynamic>? ?? []).cast<String>(),
    permissions: (json['permissions'] as List<dynamic>? ?? []).cast<String>(),
  );

  final int id;
  final String name;
  final String lastName;
  final String username;
  final String email;
  final List<String> roles;
  final List<String> permissions;

  String get fullName => '$name $lastName'.trim();

  bool can(String permission) => permissions.contains(permission);

  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
    'last_name': lastName,
    'username': username,
    'email': email,
    'roles': roles,
    'permissions': permissions,
  };
}
