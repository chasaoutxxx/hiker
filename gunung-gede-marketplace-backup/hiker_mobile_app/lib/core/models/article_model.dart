class ArticleModel {
  final dynamic id;
  final String? uuid;
  final String title;
  final String slug;
  final String? content;
  final String? excerpt;
  final String? coverImage;
  final String? categoryName;
  final String? publishedAt;
  final String? createdAt;
  final String? externalUrl;

  ArticleModel({
    this.id,
    this.uuid,
    required this.title,
    required this.slug,
    this.content,
    this.excerpt,
    this.coverImage,
    this.categoryName,
    this.publishedAt,
    this.createdAt,
    this.externalUrl,
  });

  factory ArticleModel.fromJson(Map<String, dynamic> json) {
    return ArticleModel(
      id: json['id'],
      uuid: json['uuid']?.toString(),
      title: json['title']?.toString() ?? 'Artikel Gunung Gede',
      slug: json['slug']?.toString() ?? '',
      content: json['content']?.toString(),
      excerpt: json['excerpt']?.toString() ?? json['summary']?.toString(),
      coverImage: json['cover_image']?.toString() ??
          json['image']?.toString() ??
          json['image_url']?.toString() ??
          json['thumbnail']?.toString(),
      categoryName: json['category'] is Map
          ? (json['category']['name']?.toString() ?? 'Berita')
          : json['category_name']?.toString() ?? json['category']?.toString() ?? 'Berita',
      publishedAt: json['published_at']?.toString(),
      createdAt: json['created_at']?.toString(),
      externalUrl: json['external_url']?.toString(),
    );
  }
}
