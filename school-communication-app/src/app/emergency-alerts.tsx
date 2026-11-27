import { useLocalSearchParams, useRouter } from "expo-router";
import { useState } from "react";
import {
  Alert,
  Pressable,
  SafeAreaView,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";

const CATEGORIES = [
  "Fire",
  "Security",
  "Weather",
  "Health",
  "Closure",
  "Other",
];

export default function EmergencyAlertsScreen() {
  const router = useRouter();
  const params = useLocalSearchParams();

  const userId = String(params.user_id || "");
  const fullName = String(params.full_name || "Administrator");
  const role = String(params.role || "Administrator");

  const [title, setTitle] = useState("");
  const [category, setCategory] = useState("Security");
  const [message, setMessage] = useState("");

  const [alerts] = useState<
    {
      title: string;
      category: string;
      message: string;
      status: string;
    }[]
  >([]);

  const handleCreateAlert = () => {
    if (!title.trim() || !message.trim()) {
      Alert.alert(
        "Missing Information",
        "Please enter the alert title and message.",
      );
      return;
    }

    Alert.alert(
      "Backend Connection Required",
      "The form is ready, but saving and sending alerts requires connecting this page to your PHP backend.",
    );
  };

  return (
    <SafeAreaView style={styles.safeArea}>
      <ScrollView
        contentContainerStyle={styles.container}
        keyboardShouldPersistTaps="handled"
      >
        {/* HEADER */}
        <View style={styles.header}>
          <View>
            <Text style={styles.schoolName}>Precious Moments</Text>
            <Text style={styles.schoolLabel}>SCHOOLS</Text>
          </View>

          <View style={styles.headerBadge}>
            <Text style={styles.headerBadgeText}>PM</Text>
          </View>
        </View>

        {/* BACK BUTTON */}
        <Pressable
          style={styles.backButton}
          onPress={() =>
            router.push({
              pathname: "/dashboard",
              params: {
                user_id: userId,
                full_name: fullName,
                role: role,
              },
            })
          }
        >
          <Text style={styles.backText}>← Back to Dashboard</Text>
        </Pressable>

        {/* PAGE INTRODUCTION */}
        <View style={styles.welcomeCard}>
          <View style={styles.alertIconCircle}>
            <Text style={styles.alertIcon}>🚨</Text>
          </View>

          <View style={styles.welcomeTextContainer}>
            <Text style={styles.welcomeSmall}>SCHOOL SAFETY</Text>
            <Text style={styles.welcomeName}>Emergency Alerts</Text>
            <Text style={styles.roleText}>
              Create and manage urgent school notifications.
            </Text>
          </View>
        </View>

        {/* ALERT SUMMARY */}
        <Text style={styles.sectionTitle}>Alert Overview</Text>

        <View style={styles.summaryCard}>
          <View style={styles.summaryIcon}>
            <Text style={styles.summaryEmoji}>🚨</Text>
          </View>

          <View style={{ flex: 1 }}>
            <Text style={styles.summaryNumber}>{alerts.length}</Text>
            <Text style={styles.summaryLabel}>Alerts in this session</Text>
          </View>

          <View style={styles.statusBadge}>
            <Text style={styles.statusBadgeText}>MONITOR</Text>
          </View>
        </View>

        {/* CREATE ALERT FORM */}
        <Text style={styles.sectionTitle}>Create Emergency Alert</Text>

        <View style={styles.formCard}>
          <Text style={styles.inputLabel}>Alert Title</Text>

          <TextInput
            style={styles.input}
            placeholder="e.g. School Closure Notice"
            placeholderTextColor="#8A96A3"
            value={title}
            onChangeText={setTitle}
            maxLength={100}
          />

          <Text style={styles.inputLabel}>Emergency Category</Text>

          <View style={styles.categoryGrid}>
            {CATEGORIES.map((item) => {
              const selected = category === item;

              return (
                <Pressable
                  key={item}
                  onPress={() => setCategory(item)}
                  style={[
                    styles.categoryButton,
                    selected && styles.categorySelected,
                  ]}
                >
                  <Text
                    style={[
                      styles.categoryText,
                      selected && styles.categoryTextSelected,
                    ]}
                  >
                    {item === "Fire" && "🔥 "}
                    {item === "Security" && "🛡️ "}
                    {item === "Weather" && "🌧️ "}
                    {item === "Health" && "🏥 "}
                    {item === "Closure" && "🏫 "}
                    {item === "Other" && "⚠️ "}
                    {item}
                  </Text>
                </Pressable>
              );
            })}
          </View>

          <Text style={styles.inputLabel}>Emergency Message</Text>

          <TextInput
            style={[styles.input, styles.messageInput]}
            placeholder="Describe the emergency and the action people should take..."
            placeholderTextColor="#8A96A3"
            value={message}
            onChangeText={setMessage}
            multiline
            textAlignVertical="top"
            maxLength={1000}
          />

          <Text style={styles.helperText}>
            Check the details carefully before sending an emergency
            notification.
          </Text>

          <Pressable
            style={({ pressed }) => [
              styles.createButton,
              pressed && styles.buttonPressed,
            ]}
            onPress={handleCreateAlert}
          >
            <Text style={styles.createButtonText}>
              🚨  Create Emergency Alert
            </Text>
          </Pressable>
        </View>

        {/* ALERT LIST */}
        <Text style={styles.sectionTitle}>Recent Emergency Alerts</Text>

        {alerts.length === 0 ? (
          <View style={styles.emptyCard}>
            <Text style={styles.emptyIcon}>📋</Text>
            <Text style={styles.emptyTitle}>No Alerts to Display</Text>
            <Text style={styles.emptyText}>
              Emergency alerts saved in the school database will appear here
              after the backend is connected.
            </Text>
          </View>
        ) : (
          alerts.map((item, index) => (
            <View key={index} style={styles.alertCard}>
              <Text style={styles.alertCardTitle}>{item.title}</Text>
              <Text style={styles.alertCardCategory}>{item.category}</Text>
              <Text style={styles.alertCardMessage}>{item.message}</Text>
              <Text style={styles.alertCardStatus}>{item.status}</Text>
            </View>
          ))
        )}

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
    marginBottom: 15,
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
  headerBadge: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: "#D4A72C",
    alignItems: "center",
    justifyContent: "center",
  },
  headerBadgeText: {
    color: "#071D35",
    fontSize: 16,
    fontWeight: "900",
  },
  backButton: {
    alignSelf: "flex-start",
    paddingVertical: 10,
    paddingHorizontal: 4,
    marginBottom: 12,
  },
  backText: {
    color: "#102A43",
    fontWeight: "800",
    fontSize: 13,
  },
  welcomeCard: {
    backgroundColor: "#102A43",
    borderRadius: 18,
    padding: 18,
    flexDirection: "row",
    alignItems: "center",
    marginBottom: 22,
  },
  alertIconCircle: {
    width: 55,
    height: 55,
    borderRadius: 28,
    backgroundColor: "#D4A72C",
    alignItems: "center",
    justifyContent: "center",
    marginRight: 13,
  },
  alertIcon: {
    fontSize: 27,
  },
  welcomeTextContainer: {
    flex: 1,
  },
  welcomeSmall: {
    color: "#E7C85C",
    fontSize: 10,
    fontWeight: "800",
    letterSpacing: 1.5,
  },
  welcomeName: {
    color: "#FFFFFF",
    fontSize: 20,
    fontWeight: "800",
    marginTop: 4,
  },
  roleText: {
    color: "#DCE5EE",
    fontSize: 11,
    marginTop: 5,
    lineHeight: 17,
  },
  sectionTitle: {
    color: "#102A43",
    fontSize: 19,
    fontWeight: "800",
    marginBottom: 12,
    marginTop: 3,
  },
  summaryCard: {
    backgroundColor: "#FFFFFF",
    borderRadius: 16,
    padding: 16,
    flexDirection: "row",
    alignItems: "center",
    marginBottom: 24,
    elevation: 2,
  },
  summaryIcon: {
    width: 46,
    height: 46,
    borderRadius: 13,
    backgroundColor: "#F7F0D6",
    alignItems: "center",
    justifyContent: "center",
    marginRight: 13,
  },
  summaryEmoji: {
    fontSize: 23,
  },
  summaryNumber: {
    color: "#102A43",
    fontSize: 25,
    fontWeight: "900",
  },
  summaryLabel: {
    color: "#667085",
    fontSize: 11,
    marginTop: 2,
  },
  statusBadge: {
    backgroundColor: "#F7F0D6",
    paddingHorizontal: 9,
    paddingVertical: 7,
    borderRadius: 8,
  },
  statusBadgeText: {
    color: "#80620B",
    fontSize: 9,
    fontWeight: "900",
  },
  formCard: {
    backgroundColor: "#FFFFFF",
    borderRadius: 17,
    padding: 17,
    marginBottom: 24,
    elevation: 2,
  },
  inputLabel: {
    color: "#102A43",
    fontSize: 13,
    fontWeight: "800",
    marginBottom: 8,
    marginTop: 8,
  },
  input: {
    borderWidth: 1,
    borderColor: "#DCE3EB",
    backgroundColor: "#FAFBFD",
    borderRadius: 11,
    paddingHorizontal: 13,
    paddingVertical: 12,
    fontSize: 13,
    color: "#102A43",
    marginBottom: 13,
  },
  categoryGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
    justifyContent: "space-between",
    marginBottom: 12,
  },
  categoryButton: {
    width: "48%",
    borderWidth: 1,
    borderColor: "#DCE3EB",
    backgroundColor: "#FAFBFD",
    paddingVertical: 12,
    paddingHorizontal: 9,
    borderRadius: 10,
    marginBottom: 9,
    alignItems: "center",
  },
  categorySelected: {
    backgroundColor: "#102A43",
    borderColor: "#D4A72C",
  },
  categoryText: {
    color: "#102A43",
    fontSize: 12,
    fontWeight: "700",
  },
  categoryTextSelected: {
    color: "#FFFFFF",
  },
  messageInput: {
    minHeight: 115,
    paddingTop: 13,
  },
  helperText: {
    color: "#667085",
    fontSize: 11,
    lineHeight: 17,
    marginBottom: 15,
  },
  createButton: {
    backgroundColor: "#D4A72C",
    borderRadius: 11,
    paddingVertical: 15,
    paddingHorizontal: 10,
    alignItems: "center",
  },
  buttonPressed: {
    opacity: 0.8,
  },
  createButtonText: {
    color: "#071D35",
    fontSize: 13,
    fontWeight: "900",
  },
  emptyCard: {
    backgroundColor: "#FFFFFF",
    borderRadius: 16,
    padding: 25,
    alignItems: "center",
    elevation: 2,
  },
  emptyIcon: {
    fontSize: 32,
    marginBottom: 10,
  },
  emptyTitle: {
    color: "#102A43",
    fontSize: 15,
    fontWeight: "800",
    marginBottom: 7,
  },
  emptyText: {
    color: "#667085",
    fontSize: 12,
    lineHeight: 19,
    textAlign: "center",
  },
  alertCard: {
    backgroundColor: "#FFFFFF",
    borderRadius: 15,
    padding: 16,
    marginBottom: 12,
    elevation: 2,
  },
  alertCardTitle: {
    color: "#102A43",
    fontSize: 15,
    fontWeight: "800",
  },
  alertCardCategory: {
    color: "#80620B",
    fontSize: 11,
    fontWeight: "800",
    marginTop: 6,
  },
  alertCardMessage: {
    color: "#667085",
    fontSize: 12,
    lineHeight: 18,
    marginTop: 8,
  },
  alertCardStatus: {
    color: "#2E9B5B",
    fontSize: 11,
    fontWeight: "800",
    marginTop: 10,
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
