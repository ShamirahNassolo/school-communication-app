import { useLocalSearchParams, useRouter } from "expo-router";
import { useEffect, useState } from "react";
import {
    ActivityIndicator,
    Alert,
    Pressable,
    SafeAreaView,
    ScrollView,
    StyleSheet,
    Text,
    TextInput,
    View,
} from "react-native";

const NAVY = "#071D35";
const BLUE = "#102A43";
const GOLD = "#D4A72C";
const LIGHT_GOLD = "#E7C85C";
const CREAM = "#F4EBD0";
const BG = "#F1E8D2";

// This screen expects a PHP JSON API.
// We will connect it to your database through that API.
const API_URL =
  "http://10.32.133.166/school%20communication/mobile_users_api.php";

type SchoolUser = {
  user_id: number;
  full_name: string;
  username: string;
  role: string;
  is_active: number | boolean;
  last_login: string | null;
};

const roles = [
  "Administrator",
  "Head Teacher",
  "Communication Officer",
  "Bursar",
  "Class Teacher",
];

export default function UsersScreen() {
  const router = useRouter();
  const params = useLocalSearchParams();

  const userId = String(params.user_id || "");
  const fullName = String(params.full_name || "Administrator");
  const role = String(params.role || "Administrator");

  const [users, setUsers] = useState<SchoolUser[]>([]);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [saving, setSaving] = useState(false);

  const [name, setName] = useState("");
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [selectedRole, setSelectedRole] = useState("");

  const loadUsers = async () => {
    try {
      const response = await fetch(API_URL, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "list",
          user_id: userId,
          role,
        }),
      });

      const data = await response.json();

      if (!response.ok || !data.success) {
        throw new Error(data.message || "Unable to load users.");
      }

      setUsers(data.users || []);
    } catch (error) {
      Alert.alert(
        "Users",
        error instanceof Error
          ? error.message
          : "Could not connect to the school database.",
      );
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadUsers();
  }, []);

  const activeCount = users.filter(
    (user) => user.is_active === true || Number(user.is_active) === 1,
  ).length;

  const inactiveCount = users.length - activeCount;

  const submitAction = async (payload: Record<string, unknown>) => {
    setSaving(true);

    try {
      const response = await fetch(API_URL, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          ...payload,
          user_id: userId,
          role,
        }),
      });

      const data = await response.json();

      if (!response.ok || !data.success) {
        throw new Error(data.message || "The operation failed.");
      }

      Alert.alert("Success", data.message || "Changes saved.");
      setShowForm(false);
      setName("");
      setUsername("");
      setPassword("");
      setSelectedRole("");
      await loadUsers();
    } catch (error) {
      Alert.alert(
        "Unable to complete",
        error instanceof Error ? error.message : "Please try again.",
      );
    } finally {
      setSaving(false);
    }
  };

  const addUser = () => {
    if (!name.trim() || !username.trim() || !password || !selectedRole) {
      Alert.alert("Missing information", "Please complete all fields.");
      return;
    }

    submitAction({
      action: "add",
      full_name: name.trim(),
      username: username.trim(),
      password,
      new_role: selectedRole,
    });
  };

  const changeStatus = (user: SchoolUser) => {
    if (String(user.user_id) === userId) {
      Alert.alert("Not allowed", "You cannot deactivate your own account.");
      return;
    }

    const active = user.is_active === true || Number(user.is_active) === 1;

    Alert.alert(
      active ? "Deactivate account?" : "Activate account?",
      `${user.full_name}'s account will be ${
        active ? "deactivated" : "activated"
      }.`,
      [
        { text: "Cancel", style: "cancel" },
        {
          text: "Confirm",
          onPress: () =>
            submitAction({
              action: "toggle",
              target_user_id: user.user_id,
            }),
        },
      ],
    );
  };

  const deleteUser = (user: SchoolUser) => {
    if (String(user.user_id) === userId) {
      Alert.alert("Not allowed", "You cannot delete your own account.");
      return;
    }

    Alert.alert(
      "Delete account?",
      `Delete ${user.full_name}'s account? This may affect linked records.`,
      [
        { text: "Cancel", style: "cancel" },
        {
          text: "Delete",
          style: "destructive",
          onPress: () =>
            submitAction({
              action: "delete",
              target_user_id: user.user_id,
            }),
        },
      ],
    );
  };

  return (
    <SafeAreaView style={styles.safe}>
      <ScrollView contentContainerStyle={styles.container}>
        <View style={styles.header}>
          <Pressable onPress={() => router.back()}>
            <Text style={styles.back}>‹ Back</Text>
          </Pressable>

          <View style={styles.brandRow}>
            <View style={styles.logo}>
              <Text style={styles.logoText}>PM</Text>
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.school}>PRECIOUS MOMENTS</Text>
              <Text style={styles.schoolSub}>SCHOOLS</Text>
            </View>
          </View>

          <Text style={styles.heading}>User Management</Text>
          <Text style={styles.subtitle}>
            Manage staff accounts and system access.
          </Text>

          <View style={styles.adminPill}>
            <Text style={styles.adminText}>
              {fullName} • {role}
            </Text>
          </View>
        </View>

        <View style={styles.stats}>
          <View style={styles.statCard}>
            <Text style={styles.statIcon}>👥</Text>
            <Text style={styles.statNumber}>{users.length}</Text>
            <Text style={styles.statLabel}>Total users</Text>
          </View>

          <View style={[styles.statCard, styles.goldCard]}>
            <Text style={styles.statIcon}>✓</Text>
            <Text style={styles.statNumber}>{activeCount}</Text>
            <Text style={styles.statLabel}>Active</Text>
          </View>

          <View style={styles.statCard}>
            <Text style={styles.statIcon}>⏸</Text>
            <Text style={styles.statNumber}>{inactiveCount}</Text>
            <Text style={styles.statLabel}>Inactive</Text>
          </View>
        </View>

        <View style={styles.sectionHeader}>
          <View style={{ flex: 1 }}>
            <Text style={styles.sectionTitle}>System Users</Text>
            <Text style={styles.sectionSub}>
              Accounts registered in the school system
            </Text>
          </View>

          <Pressable
            style={styles.addButton}
            onPress={() => setShowForm(!showForm)}
          >
            <Text style={styles.addButtonText}>
              {showForm ? "Cancel" : "+ Add"}
            </Text>
          </Pressable>
        </View>

        {showForm && (
          <View style={styles.formCard}>
            <Text style={styles.formTitle}>Create an account</Text>

            <Text style={styles.label}>Full name</Text>
            <TextInput
              style={styles.input}
              value={name}
              onChangeText={setName}
              placeholder="Enter full name"
              placeholderTextColor="#897D62"
            />

            <Text style={styles.label}>Username</Text>
            <TextInput
              style={styles.input}
              value={username}
              onChangeText={setUsername}
              autoCapitalize="none"
              placeholder="Choose a username"
              placeholderTextColor="#897D62"
            />

            <Text style={styles.label}>Password</Text>
            <TextInput
              style={styles.input}
              value={password}
              onChangeText={setPassword}
              secureTextEntry
              placeholder="Create a password"
              placeholderTextColor="#897D62"
            />

            <Text style={styles.label}>Choose role</Text>

            {roles.map((item) => (
              <Pressable
                key={item}
                style={[
                  styles.roleOption,
                  selectedRole === item && styles.roleSelected,
                ]}
                onPress={() => setSelectedRole(item)}
              >
                <Text style={styles.roleOptionText}>
                  {selectedRole === item ? "●  " : "○  "}
                  {item}
                </Text>
              </Pressable>
            ))}

            <Pressable
              style={[styles.saveButton, saving && { opacity: 0.6 }]}
              disabled={saving}
              onPress={addUser}
            >
              <Text style={styles.saveButtonText}>
                {saving ? "Saving..." : "Create User Account"}
              </Text>
            </Pressable>
          </View>
        )}

        <View style={styles.notice}>
          <Text style={styles.noticeTitle}>Administrator access</Text>
          <Text style={styles.noticeText}>
            Only authorised Administrators should manage system accounts.
            Passwords must be securely hashed by the PHP backend.
          </Text>
        </View>

        {loading ? (
          <ActivityIndicator
            size="large"
            color={GOLD}
            style={{ marginTop: 35 }}
          />
        ) : users.length === 0 ? (
          <View style={styles.emptyCard}>
            <Text style={styles.emptyIcon}>👤</Text>
            <Text style={styles.emptyTitle}>No user records to display</Text>
            <Text style={styles.emptyText}>
              Check the PHP API connection and try again.
            </Text>
            <Pressable style={styles.retryButton} onPress={loadUsers}>
              <Text style={styles.retryText}>Retry</Text>
            </Pressable>
          </View>
        ) : (
          users.map((user) => {
            const active =
              user.is_active === true || Number(user.is_active) === 1;

            return (
              <View key={user.user_id} style={styles.userCard}>
                <View style={styles.userTop}>
                  <View style={styles.avatar}>
                    <Text style={styles.avatarText}>
                      {user.full_name?.trim()?.charAt(0)?.toUpperCase() || "U"}
                    </Text>
                  </View>

                  <View style={{ flex: 1 }}>
                    <Text style={styles.userName}>{user.full_name}</Text>
                    <Text style={styles.username}>@{user.username}</Text>
                  </View>

                  <View
                    style={[
                      styles.status,
                      active ? styles.activeStatus : styles.inactiveStatus,
                    ]}
                  >
                    <Text style={styles.statusText}>
                      {active ? "ACTIVE" : "INACTIVE"}
                    </Text>
                  </View>
                </View>

                <View style={styles.roleBadge}>
                  <Text style={styles.roleBadgeText}>{user.role}</Text>
                </View>

                <Text style={styles.lastLogin}>
                  Last login: {user.last_login || "Never logged in"}
                </Text>

                {String(user.user_id) !== userId && (
                  <View style={styles.userActions}>
                    <Pressable
                      style={styles.statusButton}
                      onPress={() => changeStatus(user)}
                    >
                      <Text style={styles.statusButtonText}>
                        {active ? "Deactivate" : "Activate"}
                      </Text>
                    </Pressable>

                    <Pressable
                      style={styles.deleteButton}
                      onPress={() => deleteUser(user)}
                    >
                      <Text style={styles.deleteButtonText}>Delete</Text>
                    </Pressable>
                  </View>
                )}
              </View>
            );
          })
        )}

        <Pressable
          style={styles.refreshButton}
          onPress={() => {
            setLoading(true);
            loadUsers();
          }}
        >
          <Text style={styles.refreshText}>↻ Refresh user list</Text>
        </Pressable>

        <View style={styles.footer}>
          <Text style={styles.footerTitle}>PRECIOUS MOMENTS SCHOOLS</Text>
          <Text style={styles.footerText}>
            School Communication & Notification System
          </Text>
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: BG },
  container: { padding: 15, paddingBottom: 35 },
  header: {
    backgroundColor: NAVY,
    borderRadius: 22,
    padding: 20,
    borderBottomWidth: 5,
    borderBottomColor: GOLD,
    marginBottom: 17,
  },
  back: {
    color: LIGHT_GOLD,
    fontSize: 14,
    fontWeight: "700",
    marginBottom: 18,
  },
  brandRow: { flexDirection: "row", alignItems: "center", gap: 12 },
  logo: {
    width: 54,
    height: 54,
    borderRadius: 27,
    backgroundColor: GOLD,
    alignItems: "center",
    justifyContent: "center",
    borderWidth: 2,
    borderColor: LIGHT_GOLD,
  },
  logoText: { color: NAVY, fontSize: 19, fontWeight: "900" },
  school: {
    color: "#FFFFFF",
    fontSize: 14,
    fontWeight: "900",
    letterSpacing: 1,
  },
  schoolSub: {
    color: LIGHT_GOLD,
    fontSize: 12,
    fontWeight: "800",
    letterSpacing: 4,
  },
  heading: { color: "#FFFFFF", fontSize: 25, fontWeight: "900", marginTop: 23 },
  subtitle: { color: "#E5DCC5", fontSize: 12, marginTop: 5, lineHeight: 18 },
  adminPill: {
    alignSelf: "flex-start",
    backgroundColor: "#193957",
    paddingVertical: 8,
    paddingHorizontal: 12,
    borderRadius: 20,
    marginTop: 15,
  },
  adminText: { color: LIGHT_GOLD, fontSize: 11, fontWeight: "700" },
  stats: { flexDirection: "row", gap: 8, marginBottom: 24 },
  statCard: {
    flex: 1,
    backgroundColor: BLUE,
    borderRadius: 15,
    padding: 12,
    minHeight: 112,
    borderWidth: 1,
    borderColor: "#C49B32",
  },
  goldCard: { backgroundColor: GOLD, borderColor: LIGHT_GOLD },
  statIcon: { fontSize: 19, color: LIGHT_GOLD },
  statNumber: {
    color: "#FFFFFF",
    fontSize: 26,
    fontWeight: "900",
    marginTop: 7,
  },
  statLabel: {
    color: "#E9DDBD",
    fontSize: 10,
    fontWeight: "700",
    marginTop: 2,
  },
  sectionHeader: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    marginBottom: 13,
  },
  sectionTitle: { color: NAVY, fontSize: 20, fontWeight: "900" },
  sectionSub: { color: "#76694F", fontSize: 11, marginTop: 4 },
  addButton: {
    backgroundColor: GOLD,
    paddingVertical: 12,
    paddingHorizontal: 14,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: "#B48B1F",
  },
  addButtonText: { color: NAVY, fontWeight: "900", fontSize: 12 },
  formCard: {
    backgroundColor: "#E8D8A9",
    borderRadius: 17,
    padding: 17,
    marginBottom: 16,
    borderWidth: 1,
    borderColor: GOLD,
  },
  formTitle: { color: NAVY, fontSize: 18, fontWeight: "900", marginBottom: 14 },
  label: {
    color: NAVY,
    fontWeight: "800",
    fontSize: 12,
    marginBottom: 6,
    marginTop: 8,
  },
  input: {
    backgroundColor: "#FFF8E8",
    borderWidth: 1,
    borderColor: "#BCA45D",
    color: NAVY,
    padding: 12,
    borderRadius: 9,
    fontSize: 14,
  },
  roleOption: {
    padding: 11,
    borderRadius: 9,
    backgroundColor: "#F8EFD8",
    marginTop: 6,
    borderWidth: 1,
    borderColor: "#D7C48D",
  },
  roleSelected: { backgroundColor: GOLD, borderColor: NAVY },
  roleOptionText: { color: NAVY, fontWeight: "700", fontSize: 12 },
  saveButton: {
    backgroundColor: NAVY,
    padding: 15,
    borderRadius: 10,
    alignItems: "center",
    marginTop: 18,
  },
  saveButtonText: { color: LIGHT_GOLD, fontWeight: "900", fontSize: 13 },
  notice: {
    backgroundColor: "#E4D09A",
    padding: 14,
    borderRadius: 13,
    borderLeftWidth: 4,
    borderLeftColor: GOLD,
    marginBottom: 16,
  },
  noticeTitle: { color: NAVY, fontWeight: "900", fontSize: 13 },
  noticeText: { color: "#51452C", fontSize: 11, lineHeight: 17, marginTop: 5 },
  emptyCard: {
    backgroundColor: "#E8D8A9",
    padding: 25,
    borderRadius: 16,
    alignItems: "center",
    borderWidth: 1,
    borderColor: GOLD,
  },
  emptyIcon: { fontSize: 32 },
  emptyTitle: { color: NAVY, fontWeight: "900", fontSize: 15, marginTop: 10 },
  emptyText: {
    color: "#6F6040",
    fontSize: 12,
    textAlign: "center",
    marginTop: 5,
  },
  retryButton: {
    backgroundColor: GOLD,
    padding: 10,
    paddingHorizontal: 22,
    borderRadius: 9,
    marginTop: 14,
  },
  retryText: { color: NAVY, fontWeight: "900" },
  userCard: {
    backgroundColor: "#E9DDBB",
    borderRadius: 16,
    padding: 15,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: "#C7A64A",
  },
  userTop: { flexDirection: "row", alignItems: "center", gap: 10 },
  avatar: {
    width: 43,
    height: 43,
    borderRadius: 22,
    backgroundColor: NAVY,
    borderWidth: 2,
    borderColor: GOLD,
    alignItems: "center",
    justifyContent: "center",
  },
  avatarText: { color: LIGHT_GOLD, fontSize: 18, fontWeight: "900" },
  userName: { color: NAVY, fontSize: 14, fontWeight: "900" },
  username: { color: "#756644", fontSize: 12, marginTop: 3 },
  status: { borderRadius: 15, paddingVertical: 5, paddingHorizontal: 7 },
  activeStatus: { backgroundColor: "#C6E0B4" },
  inactiveStatus: { backgroundColor: "#E8B9AC" },
  statusText: { color: NAVY, fontSize: 9, fontWeight: "900" },
  roleBadge: {
    alignSelf: "flex-start",
    backgroundColor: NAVY,
    paddingVertical: 6,
    paddingHorizontal: 10,
    borderRadius: 8,
    marginTop: 13,
  },
  roleBadgeText: { color: LIGHT_GOLD, fontSize: 11, fontWeight: "800" },
  lastLogin: { color: "#756644", fontSize: 11, marginTop: 11 },
  userActions: { flexDirection: "row", gap: 9, marginTop: 13 },
  statusButton: {
    flex: 1,
    backgroundColor: BLUE,
    padding: 11,
    borderRadius: 9,
    alignItems: "center",
  },
  statusButtonText: { color: LIGHT_GOLD, fontWeight: "800", fontSize: 11 },
  deleteButton: {
    backgroundColor: "#923B30",
    padding: 11,
    paddingHorizontal: 17,
    borderRadius: 9,
    alignItems: "center",
  },
  deleteButtonText: { color: "#FFFFFF", fontWeight: "800", fontSize: 11 },
  refreshButton: {
    backgroundColor: NAVY,
    padding: 14,
    borderRadius: 11,
    alignItems: "center",
    marginTop: 8,
  },
  refreshText: { color: LIGHT_GOLD, fontWeight: "800" },
  footer: { alignItems: "center", marginTop: 25, padding: 15 },
  footerTitle: {
    color: NAVY,
    fontSize: 11,
    fontWeight: "900",
    letterSpacing: 1,
  },
  footerText: {
    color: "#76694F",
    fontSize: 10,
    marginTop: 5,
    textAlign: "center",
  },
});
