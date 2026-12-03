export interface Stand {
  public_id: string; slug: string; name: string; latitude: number; longitude: number;
  locality: string; postal_code: string; description: string | null; categories: string[];
  sale_type: string; sale_type_label: string; provider_type: string | null;
  availability_text: string | null; closed: boolean; operation_label: string; award_label?: string; verified: boolean;
  review_count?: number; display_rating?: number | null; average_rating?: number | null; freshly_restocked?: boolean; organic_declared?: boolean; distance_km: number | null; photo_url: string | null;
  map_points?: { label: string; latitude: number; longitude: number }[];
}
export interface News { id: number; body: string; published_at: string; stand_name?: string; slug?: string; photo_url: string | null; stand_photo_url?: string | null; like_count?: number; viewer_liked?: boolean; verified?: boolean; freshly_restocked?: boolean; is_fixed?: boolean | number; expires_at?: string; locality?: string; postal_code?: string }
export interface StandDetail extends Stand {
  exact_offer: string | null; street_public: string | null; house_number_public: string | null;
  location_description: string | null; public_marker_precision: string | null; website_url: string | null;
  photos: { url: string; alt: string; width: number; height: number }[]; news: News[];
  stops: { id: number; stop_name: string; weekday_label: string; recurrence_label: string; arrival_time: string; departure_time: string; latitude: number; longitude: number; cancelled_today: boolean }[];
  reviews: { id: number; rating: number; comment: string; published_at: string }[];
  review_summary: { count: number; display_rating?: number | null; average: number | null };
  self_service?: boolean; trust_box?: boolean; accepts_paypal?: boolean; accepts_wero?: boolean; social_url?: string | null;
  events: { id: number; title: string; event_date: string; start_time?: string; end_time?: string; description?: string }[];
  other_locations: Stand[]; organic?: { label?: string; control_body_code?: string; certificate_url?: string; [key: string]: unknown } | null;
  seasons: { key: string; name: string; from_month: number; to_month: number; in_season: boolean }[];
}
export interface Configuration {
  map_style: string; categories: { slug: string; name: string; icon: string }[];
  sale_types: { key: string; label: string }[]; radii: number[];
}
export interface Meta { page?: number; has_more?: boolean; limited?: boolean; total?: number; search_origin?: { latitude: number; longitude: number; place_name: string } | null }
export interface Envelope<T> { data: T; meta: Meta; error: null | { code: string; message: string } }
export type Search = { q?: string; place_id?: string; category?: string; sale_type?: string; radius?: string; bbox?: string; lat?: string; lon?: string; stand_name?: string; keyword?: string; organic?: string; saisonprodukt?: string };
