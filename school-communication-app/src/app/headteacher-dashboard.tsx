import { useLocalSearchParams, useRouter } from "expo-router";
import { useCallback, useEffect, useState } from "react";
import {
    ActivityIndicator,
    Alert,
    Pressable,
    RefreshControl,
    SafeAreaView,
    ScrollView,
    StatusBar,
    StyleSheet,
    Text,
    View,
} from "react-native";

const API_URL =
  "http://10.32.133.166/school%20communication/mobile_headteacher_dashboard.php";

const NAVY = "#071A35";
const NAVY_LIGHT = "#12345B";
const GOLD = "#D4AF37";
const LIGHT_GOLD = "#F5D76E";
const CREAM = "#FFF9E8";
const BACKGROUND = "#E8EDF4";
const MUTED = "#65758B";

type Stats = {
  classes: number;
  contacts: number;
  announcements: number;
  messages: number;
  campaigns: number;
  alerts: number;
};

const emptyStats: Stats = {
  classes: 0,
  contacts: 0,
  announcements: 0,
  messages: 0,
  campaigns: 0,
  alerts: 0,
};

const monitoringSections = [
  {
    section: "announcements",
    icon: "📢",
    title: "Announcements",
    description: "Read recent school announcements and their details.",
  },
  {
    section: "communication",
    icon: "💬",
    title: "Recent Communication",
    description: "Review messages, channels and delivery statuses.",
  },
  {
    section: "classes",
    icon: "🏫",
    title: "School Classes",
    description: "View classes, streams, teachers and class capacity.",
  },
  {
    section: "alerts",
    icon: "🚨",
    title: "Emergency Alerts",
    description: "Review recorded school emergency alerts.",
  },
  {
    section: "contacts",
    icon: "👥",
    title: "Contact Overview",
    description: "View the breakdown of school communication contacts.",
  },
];

export default function HeadTeacherDashboard() {
  const router = useRouter();

  const params = useLocalSearchParams<{
    user_id?: string;
    full_name?: string;
    role?: string;
  }>();

  const userId = String(params.user_id ?? "");
  const fullName = String(params.full_name ?? "Head Teacher");

  const [stats, setStats] = useState<Stats>(emptyStats);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState("");

  const loadDashboard = useCallback(
    async (isRefresh = false) => {
      if (!userId || !Number.isFinite(Number(userId))) {
        setError("Your login details are missing. Please log in again.");
        setLoading(false);
        setRefreshing(false);
        return;
      }

      if (isRefresh) {
        setRefreshing(true);
      } else {
        setLoading(true);
      }

      setError("");

      try {
        const response = await fetch(API_URL, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify({
            user_id: Number(userId),
          }),
        });

        const result = await response.json();

        if (!response.ok || result.success === false) {
          throw new Error(
            result.message || "Unable to load school information.",
          );
        }

        const source = result.stats ?? result.data ?? result;

        const numberFrom = (...keys: string[]) => {
          for (const key of keys) {
            const value = Number(source[key]);

            if (
              source[key] !== undefined &&
              source[key] !== null &&
              Number.isFinite(value)
            ) {
              return value;
            }
          }

          return 0;
        };

        setStats({
          classes: numberFrom("classes", "totalClasses", "total_classes"),
          contacts: numberFrom("contacts", "totalContacts", "total_contacts"),
          announcements: numberFrom(
            "announcements",
            "activeAnnouncements",
            "active_announcements",
          ),
          messages: numberFrom("messages", "totalMessages", "total_messages"),
          campaigns: numberFrom(
            "campaigns",
            "totalCampaigns",
            "total_campaigns",
          ),
          alerts: numberFrom(
            "alerts",
            "totalAlerts",
            "total_alerts",
            "emergency_alerts",
          ),
        });
      } catch (err) {
        setError(
          err instanceof Error
            ? err.message
            : "Unable to connect to the school system.",
        );
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [userId],
  );

  useEffect(() => {
    loadDashboard();
  }, [loadDashboard]);

  function openOverview() {
    router.push({
      pathname: "/headteacher-overview",
      params: {
        user_id: userId,
        full_name: fullName,
        role: "Head Teacher",
      },
    });
  }

  function openMonitoringSection(section: string) {
    router.push({
      pathname: "/headteacher-details",
      params: {
        user_id: userId,
        full_name: fullName,
        role: "Head Teacher",
        section,
      },
    });
  }

  function logout() {
    Alert.alert("Logout", "Are you sure you want to log out?", [
      { text: "Cancel", style: "cancel" },
      {
        text: "Logout",
        style: "destructive",
        onPress: () => router.replace("/"),
      },
    ]);
  }

  function StatCard({
    icon,
    label,
    value,
  }: {
    icon: string;
    label: string;
    value: number;
  }) {
    return (
      <View style={styles.statCard}>
        <View style={styles.statTop}>
          <Text style={styles.statIcon}>{icon}</Text>
          <View style={styles.goldDot} />
        </View>

        <Text style={styles.statNumber}>{loading ? "—" : value}</Text>

        <Text style={styles.statLabel}>{label}</Text>
      </View>
    );
  }

  return (
    <SafeAreaView style={styles.safe}>
      <StatusBar barStyle="light-content" backgroundColor={NAVY} />

      <ScrollView
        contentContainerStyle={styles.container}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => loadDashboard(true)}
            tintColor={GOLD}
          />
        }
      >
        <View style={styles.header}>
          <View style={styles.brandRow}>
            <View style={styles.logo}>
              <Text style={styles.logoText}>PM</Text>
            </View>

            <View style={styles.brandText}>
              <Text style={styles.schoolName}>Precious Moments</Text>
              <Text style={styles.schoolSubtitle}>SCHOOLS</Text>
            </View>
          </View>

          <View style={styles.rolePill}>
            <Text style={styles.rolePillText}>HEAD TEACHER</Text>
          </View>
        </View>

        <View style={styles.welcome}>
          <Text style={styles.eyebrow}>SCHOOL MANAGEMENT</Text>
          <Text style={styles.welcomeTitle}>Welcome back,</Text>
          <Text style={styles.name}>{fullName} 👋</Text>

          <Text style={styles.welcomeText}>
            Monitor school activities, review announcements and follow
            communication across the school from one place.
          </Text>

          <View style={styles.welcomeFooter}>
            <Text style={styles.welcomeFooterText}>SCHOOL OVERVIEW</Text>
            <Text style={styles.welcomeSymbol}>✦</Text>
          </View>
        </View>

        <View style={styles.sectionHeading}>
          <View>
            <Text style={styles.sectionTitle}>School at a glance</Text>
            <Text style={styles.sectionSubtitle}>
              Key figures from the school system
            </Text>
          </View>

          <View style={styles.liveBadge}>
            <View style={styles.liveDot} />
            <Text style={styles.liveText}>OVERVIEW</Text>
          </View>
        </View>

        {error ? (
          <View style={styles.errorCard}>
            <Text style={styles.errorTitle}>Could not load statistics</Text>
            <Text style={styles.errorText}>{error}</Text>

            <Pressable
              style={styles.retryButton}
              onPress={() => loadDashboard()}
            >
              <Text style={styles.retryText}>Try again</Text>
            </Pressable>
          </View>
        ) : null}

        {loading ? (
          <View style={styles.loading}>
            <ActivityIndicator size="large" color={GOLD} />
            <Text style={styles.loadingText}>
              Loading school information...
            </Text>
          </View>
        ) : null}

        <View style={styles.statsGrid}>
          <StatCard icon="🏫" label="Total Classes" value={stats.classes} />
          <StatCard icon="👥" label="School Contacts" value={stats.contacts} />
          <StatCard
            icon="📢"
            label="Announcements"
            value={stats.announcements}
          />
          <StatCard icon="💬" label="Messages" value={stats.messages} />
          <StatCard icon="📣" label="Campaigns" value={stats.campaigns} />
          <StatCard icon="🚨" label="Emergency Alerts" value={stats.alerts} />
        </View>

        <View style={styles.sectionHeading}>
          <View>
            <Text style={styles.sectionTitle}>Monitoring centre</Text>
            <Text style={styles.sectionSubtitle}>
              Tap a section to review its records
            </Text>
          </View>
        </View>

        <Pressable style={styles.overviewButton} onPress={openOverview}>
          <View style={styles.overviewIcon}>
            <Text style={styles.overviewEmoji}>🏫</Text>
          </View>

          <View style={styles.overviewContent}>
            <Text style={styles.overviewTitle}>School Overview</Text>
            <Text style={styles.overviewDescription}>
              Review school sections and summary information.
            </Text>
          </View>

          <Text style={styles.arrow}>›</Text>
        </Pressable>

        {monitoringSections.map((item) => (
          <Pressable
            key={item.section}
            style={styles.monitorButton}
            onPress={() => openMonitoringSection(item.section)}
          >
            <View style={styles.monitorIcon}>
              <Text style={styles.monitorEmoji}>{item.icon}</Text>
            </View>

            <View style={styles.monitorContent}>
              <Text style={styles.monitorTitle}>{item.title}</Text>
              <Text style={styles.monitorDescription}>{item.description}</Text>
            </View>

            <Text style={styles.arrow}>›</Text>
          </Pressable>
        ))}

        <View style={styles.notice}>
          <Text style={styles.noticeIcon}>✦</Text>

          <View style={styles.noticeContent}>
            <Text style={styles.noticeTitle}>Head Teacher Access</Text>
            <Text style={styles.noticeText}>
              You can review school information, announcements, communication
              records and alerts. Creating or sending communication remains with
              the authorised staff.
            </Text>
          </View>
        </View>

        <Pressable style={styles.logoutButton} onPress={logout}>
          <Text style={styles.logoutIcon}>↪</Text>
          <Text style={styles.logoutText}>Log Out</Text>
        </Pressable>

        <Text style={styles.footer}>© Precious Moments Schools</Text>
        <Text style={styles.footerSub}>
          SCHOOL COMMUNICATION NOTIFICATION SYSTEM
        </Text>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: NAVY },
  container: { paddingBottom: 28, backgroundColor: BACKGROUND },

  header: {
    backgroundColor: NAVY,
    paddingHorizontal: 20,
    paddingTop: 18,
    paddingBottom: 25,
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    borderBottomWidth: 3,
    borderBottomColor: GOLD,
  },

  brandRow: { flexDirection: "row", alignItems: "center", gap: 10 },
  logo: {
    width: 48,
    height: 48,
    borderRadius: 24,
    backgroundColor: GOLD,
    borderWidth: 3,
    borderColor: LIGHT_GOLD,
    justifyContent: "center",
    alignItems: "center",
  },
  logoText: { color: NAVY, fontSize: 17, fontWeight: "900" },
  brandText: { gap: 2 },
  schoolName: { color: "#FFFFFF", fontSize: 15, fontWeight: "800" },
  schoolSubtitle: {
    color: LIGHT_GOLD,
    fontSize: 11,
    fontWeight: "800",
    letterSpacing: 2,
  },
  rolePill: {
    backgroundColor: "#263B50",
    borderWidth: 1,
    borderColor: GOLD,
    borderRadius: 18,
    paddingHorizontal: 10,
    paddingVertical: 7,
  },
  rolePillText: { color: LIGHT_GOLD, fontSize: 9, fontWeight: "900" },

  welcome: {
    backgroundColor: NAVY_LIGHT,
    marginHorizontal: 15,
    marginTop: 17,
    borderRadius: 17,
    padding: 21,
    borderWidth: 1,
    borderColor: "#345273",
    overflow: "hidden",
  },
  eyebrow: {
    color: LIGHT_GOLD,
    fontSize: 10,
    fontWeight: "900",
    letterSpacing: 2,
    marginBottom: 13,
  },
  welcomeTitle: { color: "#E1E9F2", fontSize: 17 },
  name: {
    color: LIGHT_GOLD,
    fontSize: 24,
    fontWeight: "900",
    marginTop: 4,
  },
  welcomeText: {
    color: "#E1E9F2",
    fontSize: 13,
    lineHeight: 20,
    marginTop: 13,
  },
  welcomeFooter: {
    marginTop: 19,
    paddingTop: 13,
    borderTopWidth: 1,
    borderTopColor: "#49617A",
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
  },
  welcomeFooterText: {
    color: LIGHT_GOLD,
    fontSize: 10,
    fontWeight: "900",
    letterSpacing: 1.5,
  },
  welcomeSymbol: { color: GOLD, fontSize: 22 },

  sectionHeading: {
    marginHorizontal: 17,
    marginTop: 25,
    marginBottom: 13,
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
  },
  sectionTitle: { color: NAVY, fontSize: 18, fontWeight: "900" },
  sectionSubtitle: { color: MUTED, fontSize: 11, marginTop: 4 },
  liveBadge: {
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    backgroundColor: "#F7E9B6",
    paddingHorizontal: 9,
    paddingVertical: 7,
    borderRadius: 14,
  },
  liveDot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    backgroundColor: "#967000",
  },
  liveText: { color: NAVY, fontSize: 9, fontWeight: "900" },

  statsGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
    paddingHorizontal: 11,
    gap: 10,
  },
  statCard: {
    width: "48%",
    flexGrow: 1,
    backgroundColor: CREAM,
    borderRadius: 13,
    padding: 15,
    borderWidth: 1,
    borderColor: "#E3D39A",
    borderLeftWidth: 4,
    borderLeftColor: GOLD,
  },
  statTop: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },
  statIcon: { fontSize: 22 },
  goldDot: {
    width: 7,
    height: 7,
    borderRadius: 4,
    backgroundColor: GOLD,
  },
  statNumber: {
    color: NAVY,
    fontSize: 28,
    fontWeight: "900",
    marginTop: 13,
  },
  statLabel: { color: "#536176", fontSize: 11, marginTop: 4 },

  loading: { alignItems: "center", padding: 15, gap: 8 },
  loadingText: { color: MUTED, fontSize: 12 },

  errorCard: {
    marginHorizontal: 15,
    marginBottom: 12,
    backgroundColor: "#FCE8E6",
    borderRadius: 12,
    padding: 15,
    borderWidth: 1,
    borderColor: "#E7A6A0",
  },
  errorTitle: { color: "#8C2525", fontWeight: "900", fontSize: 14 },
  errorText: {
    color: "#8C2525",
    fontSize: 12,
    marginTop: 5,
    lineHeight: 18,
  },
  retryButton: {
    alignSelf: "flex-start",
    marginTop: 10,
    backgroundColor: NAVY,
    paddingHorizontal: 15,
    paddingVertical: 9,
    borderRadius: 8,
  },
  retryText: { color: LIGHT_GOLD, fontWeight: "800", fontSize: 12 },

  overviewButton: {
    marginHorizontal: 15,
    marginBottom: 10,
    backgroundColor: NAVY,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: GOLD,
    padding: 15,
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
  },
  overviewIcon: {
    width: 44,
    height: 44,
    backgroundColor: GOLD,
    borderRadius: 12,
    alignItems: "center",
    justifyContent: "center",
  },
  overviewEmoji: { fontSize: 22 },
  overviewContent: { flex: 1 },
  overviewTitle: { color: LIGHT_GOLD, fontSize: 14, fontWeight: "900" },
  overviewDescription: {
    color: "#E1E9F2",
    fontSize: 11,
    lineHeight: 17,
    marginTop: 5,
  },
  arrow: { color: LIGHT_GOLD, fontSize: 29 },

  monitorButton: {
    marginHorizontal: 15,
    marginBottom: 10,
    backgroundColor: "#FFFFFF",
    borderRadius: 13,
    borderWidth: 1,
    borderColor: "#D7DFE8",
    padding: 14,
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
  },
  monitorIcon: {
    width: 43,
    height: 43,
    backgroundColor: "#F7EFCF",
    borderRadius: 11,
    alignItems: "center",
    justifyContent: "center",
  },
  monitorEmoji: { fontSize: 21 },
  monitorContent: { flex: 1 },
  monitorTitle: { color: NAVY, fontSize: 13, fontWeight: "900" },
  monitorDescription: {
    color: MUTED,
    fontSize: 11,
    lineHeight: 16,
    marginTop: 4,
  },

  notice: {
    marginHorizontal: 15,
    marginTop: 12,
    padding: 15,
    borderRadius: 13,
    backgroundColor: "#F5E8BC",
    borderWidth: 1,
    borderColor: GOLD,
    flexDirection: "row",
    gap: 11,
  },
  noticeIcon: { color: "#8A6900", fontSize: 22 },
  noticeContent: { flex: 1 },
  noticeTitle: { color: NAVY, fontSize: 13, fontWeight: "900" },
  noticeText: {
    color: "#4D596B",
    fontSize: 11,
    lineHeight: 17,
    marginTop: 5,
  },

  logoutButton: {
    marginHorizontal: 15,
    marginTop: 20,
    borderRadius: 11,
    borderWidth: 1,
    borderColor: "#C7A03A",
    backgroundColor: "#F6E9BD",
    padding: 14,
    flexDirection: "row",
    justifyContent: "center",
    alignItems: "center",
    gap: 9,
  },
  logoutIcon: { color: NAVY, fontSize: 19 },
  logoutText: { color: NAVY, fontWeight: "900", fontSize: 13 },

  footer: {
    textAlign: "center",
    color: NAVY,
    fontWeight: "800",
    fontSize: 11,
    marginTop: 23,
  },
  footerSub: {
    textAlign: "center",
    color: MUTED,
    fontSize: 8,
    letterSpacing: 1,
    marginTop: 5,
  },
});
