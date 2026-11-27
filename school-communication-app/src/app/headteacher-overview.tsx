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

const EMPTY_STATS: Stats = {
  classes: 0,
  contacts: 0,
  announcements: 0,
  messages: 0,
  campaigns: 0,
  alerts: 0,
};

export default function HeadTeacherOverview() {
  const router = useRouter();

  const params = useLocalSearchParams<{
    user_id?: string;
    full_name?: string;
    role?: string;
  }>();

  const userId = String(params.user_id ?? "");
  const fullName = String(params.full_name ?? "Head Teacher");

  const [stats, setStats] = useState<Stats>(EMPTY_STATS);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState("");

  const loadOverview = useCallback(
    async (refresh = false) => {
      if (!userId || Number(userId) <= 0) {
        setError("Login details are missing. Please log in again.");
        setLoading(false);
        setRefreshing(false);
        return;
      }

      if (refresh) {
        setRefreshing(true);
      } else {
        setLoading(true);
      }

      setError("");

      try {
        const response = await fetch(API_URL, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ user_id: Number(userId) }),
        });

        const result = await response.json();

        if (!response.ok || result.success !== true) {
          throw new Error(
            result.message || "Unable to load the school overview.",
          );
        }

        const source = result.stats ?? {};

        const getNumber = (key: keyof Stats) => {
          const value = Number(source[key] ?? 0);
          return Number.isFinite(value) ? value : 0;
        };

        setStats({
          classes: getNumber("classes"),
          contacts: getNumber("contacts"),
          announcements: getNumber("announcements"),
          messages: getNumber("messages"),
          campaigns: getNumber("campaigns"),
          alerts: getNumber("alerts"),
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
    loadOverview();
  }, [loadOverview]);

  function goToDashboard() {
    router.replace({
      pathname: "/headteacher-dashboard",
      params: {
        user_id: userId,
        full_name: fullName,
        role: "Head Teacher",
      },
    });
  }

  function logout() {
    Alert.alert("Logout", "Are you sure you want to log out?", [
      { text: "Cancel", style: "cancel" },
      {
        text: "Log Out",
        style: "destructive",
        onPress: () => router.replace("/"),
      },
    ]);
  }

  const rows: {
    key: keyof Stats;
    icon: string;
    title: string;
    description: string;
  }[] = [
    {
      key: "classes",
      icon: "🏫",
      title: "School Classes",
      description: "Total classes recorded in the system",
    },
    {
      key: "contacts",
      icon: "👥",
      title: "School Contacts",
      description: "Parents and other registered contacts",
    },
    {
      key: "announcements",
      icon: "📢",
      title: "Announcements",
      description: "Announcements recorded in the system",
    },
    {
      key: "messages",
      icon: "💬",
      title: "Messages",
      description: "Messages recorded in the system",
    },
    {
      key: "campaigns",
      icon: "📣",
      title: "Communication Campaigns",
      description: "Campaigns recorded in the system",
    },
    {
      key: "alerts",
      icon: "🚨",
      title: "Emergency Alerts",
      description: "Emergency alerts recorded in the system",
    },
  ];

  return (
    <SafeAreaView style={styles.safe}>
      <StatusBar barStyle="light-content" backgroundColor={NAVY} />

      <ScrollView
        contentContainerStyle={styles.container}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => loadOverview(true)}
            tintColor={GOLD}
          />
        }
      >
        <View style={styles.header}>
          <View style={styles.brandRow}>
            <View style={styles.logo}>
              <Text style={styles.logoText}>PM</Text>
            </View>
            <View>
              <Text style={styles.schoolName}>Precious Moments</Text>
              <Text style={styles.schoolSubtitle}>SCHOOLS</Text>
            </View>
          </View>

          <Text style={styles.role}>HEAD TEACHER</Text>
        </View>

        <View style={styles.hero}>
          <Text style={styles.eyebrow}>SCHOOL MONITORING</Text>
          <Text style={styles.title}>School Overview</Text>
          <Text style={styles.greeting}>Welcome, {fullName}</Text>
          <Text style={styles.heroText}>
            Review the school's communication activity and key figures from one
            place.
          </Text>
        </View>

        <View style={styles.sectionHeading}>
          <View style={styles.goldLine} />
          <View style={{ flex: 1 }}>
            <Text style={styles.sectionTitle}>School Summary</Text>
            <Text style={styles.sectionSubtitle}>
              Latest counts from the school database
            </Text>
          </View>
        </View>

        {loading && (
          <View style={styles.statusCard}>
            <ActivityIndicator size="large" color={GOLD} />
            <Text style={styles.statusText}>Loading school overview...</Text>
          </View>
        )}

        {!!error && (
          <View style={styles.errorCard}>
            <Text style={styles.errorTitle}>Unable to load information</Text>
            <Text style={styles.errorText}>{error}</Text>
            <Pressable
              accessibilityRole="button"
              style={styles.retryButton}
              onPress={() => loadOverview()}
            >
              <Text style={styles.retryText}>Try Again</Text>
            </Pressable>
          </View>
        )}

        {!loading && !error && (
          <View style={styles.summaryCard}>
            {rows.map((item, index) => (
              <View key={item.key}>
                <View style={styles.summaryRow}>
                  <View style={styles.itemIcon}>
                    <Text style={styles.itemEmoji}>{item.icon}</Text>
                  </View>

                  <View style={styles.rowContent}>
                    <Text style={styles.rowTitle}>{item.title}</Text>
                    <Text style={styles.rowDescription}>
                      {item.description}
                    </Text>
                  </View>

                  <Text style={styles.rowNumber}>{stats[item.key]}</Text>
                </View>

                {index < rows.length - 1 && <View style={styles.separator} />}
              </View>
            ))}
          </View>
        )}

        <View style={styles.note}>
          <Text style={styles.noteIcon}>✦</Text>
          <View style={{ flex: 1 }}>
            <Text style={styles.noteTitle}>Monitoring Access</Text>
            <Text style={styles.noteText}>
              This page provides an overview for the Head Teacher.
              Administrative account management remains with the Administrator.
            </Text>
          </View>
        </View>

        <Pressable
          accessibilityRole="button"
          style={styles.backButton}
          onPress={goToDashboard}
        >
          <Text style={styles.backButtonText}>
            ‹ Back to Head Teacher Dashboard
          </Text>
        </Pressable>

        <Pressable
          accessibilityRole="button"
          style={styles.logoutButton}
          onPress={logout}
        >
          <Text style={styles.logoutText}>↪ Log Out</Text>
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
  safe: {
    flex: 1,
    backgroundColor: NAVY,
  },
  container: {
    flexGrow: 1,
    paddingBottom: 30,
    backgroundColor: BACKGROUND,
  },
  header: {
    backgroundColor: NAVY,
    paddingHorizontal: 19,
    paddingTop: 18,
    paddingBottom: 23,
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    borderBottomWidth: 3,
    borderBottomColor: GOLD,
  },
  brandRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
  },
  logo: {
    width: 46,
    height: 46,
    borderRadius: 23,
    backgroundColor: GOLD,
    borderWidth: 3,
    borderColor: LIGHT_GOLD,
    alignItems: "center",
    justifyContent: "center",
  },
  logoText: {
    color: NAVY,
    fontWeight: "900",
    fontSize: 17,
  },
  schoolName: {
    color: "#FFFFFF",
    fontSize: 14,
    fontWeight: "900",
  },
  schoolSubtitle: {
    color: LIGHT_GOLD,
    fontSize: 10,
    fontWeight: "900",
    letterSpacing: 2,
    marginTop: 3,
  },
  role: {
    color: LIGHT_GOLD,
    backgroundColor: NAVY_LIGHT,
    borderColor: GOLD,
    borderWidth: 1,
    borderRadius: 16,
    overflow: "hidden",
    paddingHorizontal: 9,
    paddingVertical: 7,
    fontSize: 9,
    fontWeight: "900",
  },
  hero: {
    margin: 15,
    padding: 21,
    backgroundColor: NAVY_LIGHT,
    borderWidth: 1,
    borderColor: "#345273",
    borderRadius: 17,
  },
  eyebrow: {
    color: LIGHT_GOLD,
    fontSize: 10,
    fontWeight: "900",
    letterSpacing: 2,
  },
  title: {
    color: "#FFFFFF",
    fontSize: 25,
    fontWeight: "900",
    marginTop: 12,
  },
  greeting: {
    color: LIGHT_GOLD,
    fontSize: 15,
    fontWeight: "800",
    marginTop: 9,
  },
  heroText: {
    color: "#E1E9F2",
    fontSize: 12,
    lineHeight: 19,
    marginTop: 10,
  },
  sectionHeading: {
    marginHorizontal: 17,
    marginTop: 8,
    marginBottom: 14,
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
  },
  goldLine: {
    width: 4,
    height: 39,
    borderRadius: 2,
    backgroundColor: GOLD,
  },
  sectionTitle: {
    color: NAVY,
    fontSize: 18,
    fontWeight: "900",
  },
  sectionSubtitle: {
    color: MUTED,
    fontSize: 11,
    marginTop: 4,
  },
  statusCard: {
    marginHorizontal: 15,
    padding: 24,
    alignItems: "center",
    gap: 10,
    backgroundColor: CREAM,
    borderRadius: 14,
  },
  statusText: {
    color: MUTED,
    fontSize: 12,
  },
  errorCard: {
    marginHorizontal: 15,
    padding: 16,
    borderRadius: 13,
    backgroundColor: "#FCE8E6",
    borderColor: "#E7A6A0",
    borderWidth: 1,
  },
  errorTitle: {
    color: "#8C2525",
    fontSize: 14,
    fontWeight: "900",
  },
  errorText: {
    color: "#8C2525",
    fontSize: 12,
    lineHeight: 18,
    marginTop: 6,
  },
  retryButton: {
    alignSelf: "flex-start",
    backgroundColor: NAVY,
    paddingHorizontal: 16,
    paddingVertical: 10,
    borderRadius: 8,
    marginTop: 12,
  },
  retryText: {
    color: LIGHT_GOLD,
    fontWeight: "900",
    fontSize: 12,
  },
  summaryCard: {
    marginHorizontal: 15,
    paddingHorizontal: 14,
    backgroundColor: CREAM,
    borderWidth: 1,
    borderColor: "#E3D39A",
    borderRadius: 15,
  },
  summaryRow: {
    flexDirection: "row",
    alignItems: "center",
    paddingVertical: 15,
    gap: 11,
  },
  itemIcon: {
    width: 43,
    height: 43,
    borderRadius: 11,
    backgroundColor: "#F5E8BC",
    alignItems: "center",
    justifyContent: "center",
  },
  itemEmoji: {
    fontSize: 21,
  },
  rowContent: {
    flex: 1,
  },
  rowTitle: {
    color: NAVY,
    fontWeight: "900",
    fontSize: 12,
  },
  rowDescription: {
    color: MUTED,
    fontSize: 10,
    lineHeight: 15,
    marginTop: 4,
  },
  rowNumber: {
    color: NAVY,
    fontSize: 23,
    fontWeight: "900",
    minWidth: 30,
    textAlign: "right",
  },
  separator: {
    height: 1,
    backgroundColor: "#E8DFC2",
  },
  note: {
    marginHorizontal: 15,
    marginTop: 18,
    padding: 15,
    backgroundColor: "#F5E8BC",
    borderColor: GOLD,
    borderWidth: 1,
    borderRadius: 13,
    flexDirection: "row",
    gap: 10,
  },
  noteIcon: {
    color: "#8A6900",
    fontSize: 22,
  },
  noteTitle: {
    color: NAVY,
    fontWeight: "900",
    fontSize: 13,
  },
  noteText: {
    color: "#4D596B",
    fontSize: 11,
    lineHeight: 17,
    marginTop: 5,
  },
  backButton: {
    marginHorizontal: 15,
    marginTop: 20,
    backgroundColor: NAVY,
    borderWidth: 1,
    borderColor: GOLD,
    borderRadius: 11,
    padding: 15,
    alignItems: "center",
  },
  backButtonText: {
    color: LIGHT_GOLD,
    fontSize: 13,
    fontWeight: "900",
  },
  logoutButton: {
    marginHorizontal: 15,
    marginTop: 10,
    backgroundColor: "#F6E9BD",
    borderWidth: 1,
    borderColor: "#C7A03A",
    borderRadius: 11,
    padding: 14,
    alignItems: "center",
  },
  logoutText: {
    color: NAVY,
    fontSize: 13,
    fontWeight: "900",
  },
  footer: {
    textAlign: "center",
    color: NAVY,
    fontSize: 11,
    fontWeight: "800",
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
