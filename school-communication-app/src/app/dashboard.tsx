import { useLocalSearchParams, useRouter } from "expo-router";
import { useEffect, useState } from "react";
import {
    ActivityIndicator,
    Alert,
    Pressable,
    RefreshControl,
    SafeAreaView,
    ScrollView,
    StyleSheet,
    Text,
    View,
} from "react-native";

export default function DashboardScreen() {
  const router = useRouter();

  const params = useLocalSearchParams();

  const userId = String(params.user_id || "");
  const fullName = String(params.full_name || "Administrator");
  const role = String(params.role || "Administrator");

  const [stats, setStats] = useState({
    contacts: 0,
    classes: 0,
    announcements: 0,
    messages: 0,
    campaigns: 0,
    users: 0,
    alerts: 0,
  });

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const loadDashboard = async () => {
    try {
      const response = await fetch(
        "http://10.32.133.166/school%20communication/mobile_dashboard.php",
        {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify({
            user_id: userId,
          }),
        },
      );

      const data = await response.json();

      if (data.success) {
        setStats(data.stats);
      } else {
        Alert.alert("Dashboard Error", data.message);
      }
    } catch (error) {
      Alert.alert(
        "Connection Error",
        "Unable to load dashboard information. Please make sure XAMPP is running and your phone is connected to the same network.",
      );

      console.log("Dashboard error:", error);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  };

  useEffect(() => {
    loadDashboard();
  }, []);

  const onRefresh = () => {
    setRefreshing(true);
    loadDashboard();
  };

  const logout = () => {
    Alert.alert("Logout", "Are you sure you want to logout?", [
      {
        text: "Cancel",
        style: "cancel",
      },
      {
        text: "Logout",
        style: "destructive",
        onPress: () => router.replace("/"),
      },
    ]);
  };

  return (
    <SafeAreaView style={styles.safeArea}>
      <ScrollView
        contentContainerStyle={styles.container}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={onRefresh} />
        }
      >
        {/* HEADER */}
        <View style={styles.header}>
          <View>
            <Text style={styles.schoolName}>Precious Moments</Text>
            <Text style={styles.schoolLabel}>SCHOOLS</Text>
          </View>

          <Pressable style={styles.logoutButton} onPress={logout}>
            <Text style={styles.logoutText}>Logout</Text>
          </Pressable>
        </View>

        {/* WELCOME SECTION */}
        <View style={styles.welcomeCard}>
          <View style={styles.badge}>
            <Text style={styles.badgeText}>PM</Text>
          </View>

          <View style={styles.welcomeTextContainer}>
            <Text style={styles.welcomeSmall}>Welcome back,</Text>

            <Text style={styles.welcomeName}>{fullName}</Text>

            <Text style={styles.roleText}>{role}</Text>
          </View>
        </View>

        {/* SYSTEM STATUS */}
        <View style={styles.statusCard}>
          <View style={styles.statusDot} />

          <View style={{ flex: 1 }}>
            <Text style={styles.statusTitle}>System Status</Text>

            <Text style={styles.statusText}>
              Online and connected to school database
            </Text>
          </View>

          <Text style={styles.onlineText}>ONLINE</Text>
        </View>

        {/* SECTION TITLE */}
        <Text style={styles.sectionTitle}>School Overview</Text>

        {/* STATISTICS */}
        {loading ? (
          <View style={styles.loadingBox}>
            <ActivityIndicator size="large" color="#D4A72C" />

            <Text style={styles.loadingText}>
              Loading school information...
            </Text>
          </View>
        ) : (
          <View style={styles.statsGrid}>
            <StatCard number={stats.contacts} title="Contacts" icon="👥" />

            <StatCard number={stats.classes} title="Classes" icon="🏫" />

            <StatCard
              number={stats.announcements}
              title="Announcements"
              icon="📢"
            />

            <StatCard number={stats.messages} title="Messages" icon="💬" />

            <StatCard number={stats.campaigns} title="Campaigns" icon="📨" />

            <StatCard number={stats.users} title="Users" icon="👤" />

            <StatCard
              number={stats.alerts}
              title="Emergency Alerts"
              icon="🚨"
            />

            <View style={styles.statCard}>
              <Text style={styles.statIcon}>⚙️</Text>

              <Text style={styles.statNumber}>✓</Text>

              <Text style={styles.statTitle}>System</Text>

              <Text style={styles.statSubtitle}>Operational</Text>
            </View>
          </View>
        )}

        {/* QUICK ACTIONS */}
        <Text style={styles.sectionTitle}>Quick Actions</Text>

        <View style={styles.actionsGrid}>
          <ActionButton
            icon="👥"
            title="Contacts"
            onPress={() => router.push("/contacts")}
          />
          <ActionButton
            icon="💬"
            title="Messages"
            onPress={() => router.push("/messages")}
          />

          <ActionButton
            icon="🏫"
            title="Classes"
            onPress={() => router.push("/classes")}
          />

          <ActionButton
            icon="📢"
            title="Announcement"
            onPress={() => router.push("/announcements")}
          />

          <ActionButton
            icon="👤"
            title="Users"
            onPress={() =>
              router.push({
                pathname: "/users",
                params: {
                  user_id: userId,
                  full_name: fullName,
                  role: role,
                },
              })
            }
          />

          <ActionButton
            icon="📣"
            title="Campaigns"
            onPress={() =>
              router.push({
                pathname: "/campaigns",
                params: {
                  user_id: String(userId),
                },
              })
            }
          />

          <ActionButton
            icon="🚨"
            title="Emergency Alert"
            onPress={() =>
              router.push({
                pathname: "/emergency-alerts",
                params: {
                  user_id: userId,
                  full_name: fullName,
                  role: role,
                },
              } as any)
            }
          />
        </View>

        {/* FOOTER */}
        <View style={styles.footer}>
          <Text style={styles.footerSchool}>Precious Moments Schools</Text>

          <Text style={styles.footerText}>
            School Communication & Notification System
          </Text>
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

/* STAT CARD */

function StatCard({
  number,
  title,
  icon,
}: {
  number: number;
  title: string;
  icon: string;
}) {
  return (
    <View style={styles.statCard}>
      <Text style={styles.statIcon}>{icon}</Text>

      <Text style={styles.statNumber}>{number}</Text>

      <Text style={styles.statTitle}>{title}</Text>
    </View>
  );
}

/* QUICK ACTION BUTTON */

function ActionButton({
  icon,
  title,
  onPress,
}: {
  icon: string;
  title: string;
  onPress: () => void;
}) {
  return (
    <Pressable
      style={({ pressed }) => [
        styles.actionButton,
        pressed && styles.actionPressed,
      ]}
      onPress={onPress}
    >
      <View style={styles.actionIconCircle}>
        <Text style={styles.actionIcon}>{icon}</Text>
      </View>

      <Text style={styles.actionTitle}>{title}</Text>
    </Pressable>
  );
}

/* STYLES */

const styles = StyleSheet.create({
  safeArea: {
    flex: 1,
    backgroundColor: "#F4F7FB",
  },

  container: {
    padding: 18,
    paddingBottom: 35,
  },

  header: {
    backgroundColor: "#071D35",
    borderRadius: 18,
    padding: 18,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    marginBottom: 18,
  },

  schoolName: {
    color: "#FFFFFF",
    fontSize: 21,
    fontWeight: "800",
  },

  schoolLabel: {
    color: "#D4A72C",
    fontSize: 11,
    fontWeight: "800",
    letterSpacing: 4,
    marginTop: 2,
  },

  logoutButton: {
    backgroundColor: "#D4A72C",
    paddingHorizontal: 14,
    paddingVertical: 9,
    borderRadius: 9,
  },

  logoutText: {
    color: "#071D35",
    fontWeight: "800",
    fontSize: 12,
  },

  welcomeCard: {
    backgroundColor: "#102A43",
    borderRadius: 18,
    padding: 20,
    flexDirection: "row",
    alignItems: "center",
    marginBottom: 14,
  },

  badge: {
    width: 65,
    height: 65,
    borderRadius: 33,
    backgroundColor: "#D4A72C",
    alignItems: "center",
    justifyContent: "center",
    marginRight: 15,
  },

  badgeText: {
    color: "#071D35",
    fontSize: 21,
    fontWeight: "900",
  },

  welcomeTextContainer: {
    flex: 1,
  },

  welcomeSmall: {
    color: "#DCE5EE",
    fontSize: 12,
  },

  welcomeName: {
    color: "#FFFFFF",
    fontSize: 21,
    fontWeight: "800",
    marginTop: 2,
  },

  roleText: {
    color: "#E7C85C",
    fontSize: 12,
    fontWeight: "700",
    marginTop: 4,
  },

  statusCard: {
    backgroundColor: "#FFFFFF",
    borderRadius: 15,
    padding: 15,
    flexDirection: "row",
    alignItems: "center",
    marginBottom: 22,
    elevation: 2,
  },

  statusDot: {
    width: 12,
    height: 12,
    borderRadius: 6,
    backgroundColor: "#2E9B5B",
    marginRight: 12,
  },

  statusTitle: {
    color: "#102A43",
    fontWeight: "800",
    fontSize: 14,
  },

  statusText: {
    color: "#667085",
    fontSize: 11,
    marginTop: 2,
  },

  onlineText: {
    color: "#2E9B5B",
    fontWeight: "900",
    fontSize: 10,
  },

  sectionTitle: {
    color: "#102A43",
    fontSize: 19,
    fontWeight: "800",
    marginBottom: 12,
  },

  statsGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
    justifyContent: "space-between",
    marginBottom: 24,
  },

  statCard: {
    width: "48%",
    backgroundColor: "#FFFFFF",
    borderRadius: 16,
    padding: 16,
    marginBottom: 12,
    minHeight: 135,
    elevation: 3,
  },

  statIcon: {
    fontSize: 22,
    marginBottom: 8,
  },

  statNumber: {
    color: "#102A43",
    fontSize: 27,
    fontWeight: "900",
  },

  statTitle: {
    color: "#102A43",
    fontSize: 13,
    fontWeight: "800",
    marginTop: 2,
  },

  statSubtitle: {
    color: "#667085",
    fontSize: 11,
    marginTop: 4,
  },

  loadingBox: {
    backgroundColor: "#FFFFFF",
    borderRadius: 16,
    padding: 30,
    alignItems: "center",
    marginBottom: 24,
  },

  loadingText: {
    color: "#667085",
    marginTop: 12,
    fontSize: 13,
  },

  actionsGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
    justifyContent: "space-between",
  },

  actionButton: {
    width: "48%",
    backgroundColor: "#FFFFFF",
    borderRadius: 15,
    padding: 15,
    marginBottom: 12,
    flexDirection: "row",
    alignItems: "center",
    elevation: 2,
  },

  actionPressed: {
    backgroundColor: "#F1E5BE",
  },

  actionIconCircle: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: "#F7F0D6",
    alignItems: "center",
    justifyContent: "center",
    marginRight: 9,
  },

  actionIcon: {
    fontSize: 18,
  },

  actionTitle: {
    flex: 1,
    color: "#102A43",
    fontSize: 12,
    fontWeight: "800",
  },

  footer: {
    alignItems: "center",
    marginTop: 25,
  },

  footerSchool: {
    color: "#102A43",
    fontSize: 12,
    fontWeight: "800",
  },

  footerText: {
    color: "#8A96A3",
    fontSize: 10,
    marginTop: 4,
    textAlign: "center",
  },
});
